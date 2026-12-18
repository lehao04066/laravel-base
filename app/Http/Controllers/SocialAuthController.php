<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\RegistrationOtpDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SocialAuthController extends Controller
{
    public function redirect(string $provider, Request $request): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'zalo'], true), 404);
        $config = config('services.'.$provider);
        abort_if(empty($config['client_id']) || empty($config['client_secret']), 503, 'Chưa cấu hình đăng nhập '.$this->providerLabel($provider).'.');

        $state = Str::random(40);
        $redirectUri = route('social.callback', ['provider' => $provider]);
        $request->session()->put('social_oauth.'.$provider, ['state' => $state]);

        if ($provider === 'google') {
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

        $verifier = Str::random(64);
        $request->session()->put('social_oauth.zalo.verifier', $verifier);
        $query = http_build_query([
            'app_id' => $config['client_id'],
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);

        return redirect('https://oauth.zaloapp.com/v4/permission?'.$query);
    }

    public function callback(string $provider, Request $request): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'zalo'], true), 404);
        $oauthSession = $request->session()->pull('social_oauth.'.$provider);
        if (! $oauthSession || ! hash_equals((string) ($oauthSession['state'] ?? ''), (string) $request->query('state'))) {
            return redirect()->route('login')->withErrors(['social' => 'Phiên đăng nhập mạng xã hội không hợp lệ hoặc đã hết hạn. Hãy thử lại.']);
        }
        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('login')->withErrors(['social' => 'Bạn đã hủy đăng nhập hoặc nhà cung cấp từ chối yêu cầu.']);
        }

        try {
            $profile = $provider === 'google'
                ? $this->googleProfile((string) $request->query('code'))
                : $this->zaloProfile((string) $request->query('code'), (string) ($oauthSession['verifier'] ?? ''));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors(['social' => 'Không thể xác thực tài khoản '.$this->providerLabel($provider).'. Vui lòng thử lại.']);
        }

        // Google OpenID Connect returns the stable account identifier as `sub`;
        // Zalo Social API returns it as `id`.
        $providerId = trim((string) ($profile['id'] ?? $profile['sub'] ?? ''));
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

        if ($email !== '' && $verified) {
            return $this->mergeByVerifiedEmail($provider, $providerId, $profile, $email, $request);
        }

        if ($provider === 'google') {
            return redirect()->route('login')->withErrors(['social' => 'Google chưa xác minh email của tài khoản này. Hãy xác minh email trong Google rồi thử lại.']);
        }

        // Zalo profile APIs may omit email. Verify the mailbox before matching or creating an account.
        $request->session()->put('pending_social_identity', [
            'provider' => $provider,
            'provider_user_id' => $providerId,
            'name' => trim((string) ($profile['name'] ?? '')) ?: 'Người dùng Zalo',
            'provider_email' => $email ?: null,
        ]);

        return redirect()->route('social.email.form');
    }

    public function showEmailForm(Request $request)
    {
        abort_unless($request->session()->has('pending_social_identity'), 404);

        return view('auth.social-email');
    }

    public function sendEmailOtp(Request $request, RegistrationOtpDelivery $otpDelivery): RedirectResponse
    {
        abort_unless($request->session()->has('pending_social_identity'), 404);
        $validated = $request->validate(['email' => ['required', 'email:rfc', 'max:255']]);
        $email = Str::lower(trim($validated['email']));
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            $otpDelivery->send('email', $email, $otp);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['email' => 'Không gửi được mã xác minh. Hãy kiểm tra cấu hình email của hệ thống.'])->withInput();
        }

        $pending = $request->session()->get('pending_social_identity');
        $request->session()->put('pending_social_identity', array_merge($pending, [
            'email' => $email,
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes(3)->timestamp,
            'attempts' => 0,
        ]));

        return redirect()->route('social.email.form')->with('status', 'Mã xác minh đã được gửi đến email. Mã có hiệu lực trong 3 phút.');
    }

    public function verifyEmailOtp(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('pending_social_identity');
        abort_unless(is_array($pending) && isset($pending['otp_hash'], $pending['email']), 404);
        $validated = $request->validate(['otp' => ['required', 'digits:6']]);

        if (($pending['expires_at'] ?? 0) < now()->timestamp) {
            $request->session()->forget('pending_social_identity');

            return redirect()->route('login')->withErrors(['social' => 'Mã xác minh đã hết hạn. Hãy đăng nhập Zalo lại để nhận mã mới.']);
        }
        if (($pending['attempts'] ?? 0) >= 5) {
            $request->session()->forget('pending_social_identity');

            return redirect()->route('login')->withErrors(['social' => 'Bạn đã nhập sai mã quá số lần cho phép. Hãy bắt đầu đăng nhập lại.']);
        }
        if (! Hash::check($validated['otp'], $pending['otp_hash'])) {
            $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
            $request->session()->put('pending_social_identity', $pending);

            return back()->withErrors(['otp' => 'Mã xác minh không đúng.']);
        }

        $email = Str::lower(trim($pending['email']));
        $provider = $pending['provider'];
        $providerId = $pending['provider_user_id'];
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            $user = User::create([
                'name' => $pending['name'],
                'email' => $email,
                'email_verified_at' => now(),
                'password' => Str::random(48),
                'role' => 'client',
            ]);
        } elseif (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        try {
            $this->attachIdentity($user, $provider, $providerId, $pending['provider_email'] ?? $email);
        } catch (Throwable $exception) {
            report($exception);
            $request->session()->forget('pending_social_identity');

            return redirect()->route('login')->withErrors(['social' => 'Tài khoản Zalo này đã được liên kết với một tài khoản GoSport khác.']);
        }

        $request->session()->forget('pending_social_identity');

        return $this->loginUser($user, $request, 'Email đã được xác minh và tài khoản Zalo được ghép với tài khoản GoSport tương ứng.');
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

    private function zaloProfile(string $code, string $verifier): array
    {
        $config = config('services.zalo');
        $tokens = Http::withHeaders(['secret_key' => $config['client_secret']])
            ->asForm()->acceptJson()->timeout(15)->post('https://oauth.zaloapp.com/v4/access_token', [
                'app_id' => $config['client_id'],
                'grant_type' => 'authorization_code',
                'code' => $code,
                'code_verifier' => $verifier,
            ])->throw()->json();
        $accessToken = $tokens['access_token'] ?? '';
        if ($accessToken === '') {
            throw new \RuntimeException('Zalo did not return an access token.');
        }

        $profile = Http::acceptJson()->timeout(15)->get('https://graph.zalo.me/v2.0/me', [
            'access_token' => $accessToken,
            'fields' => 'id,name,picture,email',
        ])->throw()->json();

        return [
            'id' => $profile['id'] ?? null,
            'name' => $profile['name'] ?? null,
            'email' => $profile['email'] ?? null,
            'email_verified' => false,
            'picture' => data_get($profile, 'picture.data.url'),
        ];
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
            throw new \RuntimeException('Social identity already belongs to another account.');
        }
        $userProvider = SocialAccount::where('user_id', $user->id)->where('provider', $provider)->first();
        if ($userProvider && $userProvider->provider_user_id !== $providerId) {
            throw new \RuntimeException('The user already linked another identity for this provider.');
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
        return $provider === 'google' ? 'Google' : 'Zalo';
    }
}
