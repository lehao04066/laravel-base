<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SocialAuthController extends Controller
{
    public function redirect(string $provider, Request $request): RedirectResponse
    {
        abort_unless($provider === 'google', 404);
        $config = config('services.'.$provider);
        if (empty($config['client_id']) || empty($config['client_secret'])) {
            return redirect()->route('login')->with('error', 'Đăng nhập Google chưa được cấu hình. Bạn có thể đăng nhập bằng mật khẩu.');
        }

        $state = Str::random(40);
        $redirectUri = route('social.callback', ['provider' => $provider]);
        $request->session()->put('social_oauth.'.$provider, ['state' => $state]);
        $query = http_build_query([
            'client_id' => $config['client_id'],
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(string $provider, Request $request): RedirectResponse
    {
        abort_unless($provider === 'google', 404);
        $oauthSession = $request->session()->pull('social_oauth.'.$provider);
        if (! $oauthSession || ! hash_equals((string) ($oauthSession['state'] ?? ''), (string) $request->query('state'))) {
            return redirect()->route('login')->withErrors(['social' => 'Phiên đăng nhập mạng xã hội không hợp lệ hoặc đã hết hạn. Hãy thử lại.']);
        }
        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('login')->withErrors(['social' => 'Bạn đã hủy đăng nhập hoặc nhà cung cấp từ chối yêu cầu.']);
        }

        try {
            $profile = $this->googleProfile((string) $request->query('code'));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors(['social' => 'Không thể xác thực tài khoản '.$this->providerLabel($provider).'. Vui lòng thử lại.']);
        }

        // Google OpenID Connect returns the stable account identifier as `sub`.
        $providerId = trim((string) ($profile['sub'] ?? $profile['id'] ?? ''));
        if ($providerId === '') {
            return redirect()->route('login')->withErrors(['social' => 'Nhà cung cấp không trả về mã tài khoản hợp lệ.']);
        }

        $identity = SocialAccount::with('user')->where('provider', $provider)->where('provider_user_id', $providerId)->first();
        if ($identity) {
            if (Auth::check() && $identity->user_id !== Auth::id()) {
                return redirect()->route('login')->withErrors(['social' => 'Tài khoản mạng xã hội này đã được ghép với một tài khoản GoSport khác.']);
            }

            return $this->loginUser($identity->user, $request);
        }

        // A logged-in GoSport member can explicitly bind a provider identity to their account.
        if (Auth::check()) {
            $this->attachIdentity(Auth::user(), $provider, $providerId, $profile['email'] ?? null);

            return redirect()->intended(route('home'))->with('success', 'Đã liên kết tài khoản '.$this->providerLabel($provider).' với tài khoản GoSport hiện tại.');
        }

        $email = isset($profile['email']) ? Str::lower(trim((string) $profile['email'])) : '';
        $verified = $provider === 'google' && filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($email === '' || ! $verified) {
            return redirect()->route('login')->withErrors(['social' => 'Google chưa xác minh email của tài khoản này. Hãy xác minh email trong Google rồi thử lại.']);
        }

        return $this->mergeByVerifiedEmail($provider, $providerId, $profile, $email, $request);
    }

    private function googleProfile(string $code): array
    {
        $config = config('services.google');
        $tokens = Http::asForm()->acceptJson()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => route('social.callback', ['provider' => 'google']),
            'grant_type' => 'authorization_code',
        ])->throw()->json();

        return Http::withToken($tokens['access_token'] ?? '')->acceptJson()->timeout(15)
            ->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
    }

    private function mergeByVerifiedEmail(string $provider, string $providerId, array $profile, string $email, Request $request): RedirectResponse
    {
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            $user = User::create([
                'name' => trim((string) ($profile['name'] ?? '')) ?: 'Người dùng GoSport',
                'email' => $email,
                'email_verified_at' => now(),
                'password' => Str::random(48),
                'role' => 'client',
                'avatar' => $profile['picture'] ?? null,
            ]);
        } elseif (! $user->email_verified_at) {
            // A verified Google claim proves control of the matching address for this sign-in.
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        try {
            $this->attachIdentity($user, $provider, $providerId, $email);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors(['social' => 'Tài khoản Google này đã được liên kết với một tài khoản GoSport khác.']);
        }

        return $this->loginUser($user, $request, 'Đăng nhập thành công. Tài khoản Google đã được ghép theo email đã xác minh.');
    }

    private function attachIdentity(User $user, string $provider, string $providerId, ?string $providerEmail): void
    {
        $existing = SocialAccount::where('provider', $provider)->where('provider_user_id', $providerId)->first();
        if ($existing && $existing->user_id !== $user->id) {
            throw new \RuntimeException('Tài khoản đăng nhập mạng xã hội này đã được liên kết với tài khoản khác.');
        }
        $userProvider = SocialAccount::where('user_id', $user->id)->where('provider', $provider)->first();
        if ($userProvider && $userProvider->provider_user_id !== $providerId) {
            throw new \RuntimeException('Tài khoản của bạn đã liên kết với một tài khoản khác của nhà cung cấp này.');
        }

        SocialAccount::firstOrCreate(
            ['provider' => $provider, 'provider_user_id' => $providerId],
            ['user_id' => $user->id, 'provider_email' => $providerEmail]
        );
    }

    private function loginUser(User $user, Request $request, ?string $message = null): RedirectResponse
    {
        $user->refreshLockIfExpired();
        if (! $user->is_active) {
            return redirect()->route('login')->withErrors(['social' => 'Tài khoản GoSport của bạn đang bị khóa. Vui lòng liên hệ quản trị viên.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        $target = match ($user->role) {
            'super_admin', 'admin' => route('admin.dashboard'),
            'owner' => route('owner.dashboard'),
            'staff' => route('staff.dashboard'),
            default => route('home'),
        };

        return redirect()->intended($target)->with('success', $message ?? 'Đăng nhập thành công bằng tài khoản mạng xã hội.');
    }

    private function providerLabel(string $provider): string
    {
        return 'Google';
    }
}
