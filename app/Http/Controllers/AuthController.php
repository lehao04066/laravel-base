<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\RegistrationCode;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
            if (Auth::user()->role === 'owner') {
                return redirect()->route('owner.dashboard');
            }
            if (Auth::user()->role === 'staff') {
                return redirect()->route('staff.dashboard');
            }

            return redirect()->route('home');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập email hoặc số điện thoại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $maxAttempts = max(1, (int) config('auth.login_lockout.max_attempts', 5));
        $decaySeconds = max(60, (int) config('auth.login_lockout.decay_seconds', 900));
        $field = filter_var($request->email, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $existingUser = User::where($field, $request->email)->first();
        $identity = $existingUser ? 'user:'.$existingUser->id : Str::lower(trim($credentials['email']));
        $attemptKey = 'login:'.hash('sha256', $identity.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($attemptKey, $maxAttempts)) {
            $secondsRemaining = RateLimiter::availableIn($attemptKey);

            return back()->withErrors([
                'email' => 'Bạn đã nhập sai mật khẩu quá '.$maxAttempts.' lần. Vui lòng thử lại sau '.max(1, (int) ceil($secondsRemaining / 60)).' phút.',
            ])->onlyInput('email');
        }

        $existingUser?->refreshLockIfExpired();

        if ($existingUser && ! $existingUser->is_active) {
            return back()->withErrors([
                'email' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.',
            ])->onlyInput('email');
        }

        $userCreds = [$field => $request->email, 'password' => $request->password, 'is_active' => true];

        if (Auth::attempt($userCreds)) {
            RateLimiter::clear($attemptKey);
            $request->session()->regenerate();
            $request->session()->put('last_activity_at', now()->timestamp);

            $user = Auth::user();
            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))->with('success', 'Đăng nhập quản trị thành công.');
            }
            if ($user->role === 'owner') {
                return redirect()->intended(route('owner.dashboard'))->with('success', 'Đăng nhập chủ sân thành công.');
            }
            if ($user->role === 'staff') {
                return redirect()->intended(route('staff.dashboard'))->with('success', 'Đăng nhập lễ tân thành công.');
            }

            return redirect()->intended(route('home'))->with('success', 'Đăng nhập thành công! Chào mừng bạn đến với GoSport.');
        }

        RateLimiter::hit($attemptKey, $decaySeconds);

        if (RateLimiter::tooManyAttempts($attemptKey, $maxAttempts)) {
            return back()->withErrors([
                'email' => 'Bạn đã nhập sai mật khẩu '.$maxAttempts.' lần. Đăng nhập tạm khóa trong '.max(1, (int) ceil($decaySeconds / 60)).' phút.',
            ])->onlyInput('email');
        }

        $message = $existingUser
            ? 'Mật khẩu không đúng. Bạn còn '.max(0, $maxAttempts - RateLimiter::attempts($attemptKey)).' lần thử.'
            : 'Email hoặc số điện thoại này chưa được đăng ký.';

        return back()->withErrors(['email' => $message])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('home');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{10,11}$/', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.unique' => 'Email này đã được đăng ký tài khoản.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'phone.regex' => 'Số điện thoại không đúng định dạng (10-11 chữ số).',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải từ 8 ký tự trở lên.',
            'password.letters' => 'Mật khẩu phải có ít nhất một chữ cái.',
            'password.numbers' => 'Mật khẩu phải có ít nhất một chữ số.',
            'password.confirmed' => 'Xác nhận mật khẩu không trùng khớp.',
        ]);

        if ($mailError = $this->registrationMailConfigurationError()) {
            return back()->withErrors(['email' => $mailError])->onlyInput('name', 'email', 'phone');
        }

        $code = (string) random_int(100000, 999999);
        try {
            Notification::route('mail', $validated['email'])->notify(new RegistrationCode($code));
        } catch (\Exception $error) {
            report($error);

            return back()->withErrors(['email' => 'Máy chủ email từ chối gửi mã xác thực. Hãy kiểm tra tài khoản SMTP và thử lại.'])->onlyInput('name', 'email', 'phone');
        }
        $request->session()->put('registration', [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'code_hash' => Hash::make($code),
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('register.challenge');
    }

    public function showRegistrationOtp(Request $request)
    {
        $pending = $request->session()->get('registration');
        if (! $pending || $pending['expires'] <= now()->timestamp) {
            $request->session()->forget('registration');

            return redirect()->route('register')->withErrors(['email' => 'Phiên đăng ký đã hết hạn. Vui lòng đăng ký lại.']);
        }

        return view('auth.verify-registration');
    }

    public function resendRegistrationOtp(Request $request)
    {
        $pending = $request->session()->get('registration');
        if (! $pending || $pending['expires'] <= now()->timestamp) {
            $request->session()->forget('registration');

            return redirect()->route('register')->withErrors(['email' => 'Phiên đăng ký đã hết hạn. Vui lòng đăng ký lại.']);
        }

        if ($mailError = $this->registrationMailConfigurationError()) {
            return back()->withErrors(['code' => $mailError]);
        }

        $code = (string) random_int(100000, 999999);
        try {
            Notification::route('mail', $pending['email'])->notify(new RegistrationCode($code));
        } catch (\Exception $error) {
            report($error);

            return back()->withErrors(['code' => 'Không gửi được mã mới. Vui lòng thử lại.']);
        }

        $pending['code_hash'] = Hash::make($code);
        $pending['expires'] = now()->addMinutes(10)->timestamp;
        $request->session()->put('registration', $pending);

        return back()->with('status', 'Đã gửi mã xác thực mới đến email của bạn.');
    }

    private function registrationMailConfigurationError(): ?string
    {
        if (config('mail.default') !== 'smtp') {
            return null;
        }

        $smtp = config('mail.mailers.smtp', []);
        $missing = [];
        if (trim((string) ($smtp['host'] ?? '')) === '') {
            $missing[] = 'MAIL_HOST';
        }
        if (trim((string) config('mail.from.address')) === '') {
            $missing[] = 'MAIL_FROM_ADDRESS';
        }
        if (trim((string) ($smtp['username'] ?? '')) !== '' && trim((string) ($smtp['password'] ?? '')) === '') {
            $missing[] = 'MAIL_PASSWORD';
        }

        if ($missing === []) {
            return null;
        }

        $message = 'Chưa gửi được mã xác thực: cấu hình SMTP còn thiếu '.implode(', ', $missing).'.';
        if (in_array('MAIL_PASSWORD', $missing, true) && str_contains(strtolower((string) ($smtp['host'] ?? '')), 'gmail')) {
            $message .= ' Với Gmail, hãy dùng App Password trong MAIL_PASSWORD, không dùng mật khẩu đăng nhập Gmail.';
        }

        return $message;
    }

    public function verifyRegistration(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $pending = $request->session()->get('registration');
        if (! $pending || $pending['expires'] <= now()->timestamp) {
            $request->session()->forget('registration');

            return redirect()->route('register')->withErrors(['email' => 'Mã đã hết hạn. Vui lòng đăng ký lại.']);
        }
        if (! Hash::check($data['code'], $pending['code_hash'])) {
            return back()->withErrors(['code' => 'Mã xác thực không đúng.']);
        }
        $request->session()->forget('registration');
        try {
            $user = User::create([
                'name' => $pending['name'], 'email' => $pending['email'], 'phone' => $pending['phone'],
                'password' => $pending['password'], 'role' => 'client',
            ]);
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('register')->withErrors(['email' => 'Email hoặc số điện thoại đã được đăng ký.']);
        }
        $user->markEmailAsVerified();
        Auth::login($user);

        return redirect()->route('home')->with('success', 'Đăng ký tài khoản thành viên GoSport thành công!');
    }

    public function sendResetLink(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email']]);
        PasswordBroker::sendResetLink($credentials);

        return back()->with('status', 'Nếu email đã đăng ký, bạn sẽ nhận được liên kết đặt lại mật khẩu.');
    }

    public function resetPassword(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $status = PasswordBroker::reset($credentials, function (User $user, string $password) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });

        return $status === PasswordBroker::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Đã cập nhật mật khẩu.')
            : back()->withErrors(['email' => 'Liên kết không hợp lệ hoặc đã hết hạn.']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Đã đăng xuất tài khoản an toàn.');
    }
}
