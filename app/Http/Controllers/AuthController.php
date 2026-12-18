<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PendingRegistration;
use App\Services\RegistrationOtpDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
        $attemptKey = 'login:'.hash('sha256', Str::lower(trim($credentials['email'])).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($attemptKey, $maxAttempts)) {
            $secondsRemaining = RateLimiter::availableIn($attemptKey);

            return back()->withErrors([
                'email' => 'Bạn đã nhập sai mật khẩu quá '.$maxAttempts.' lần. Vui lòng thử lại sau '.max(1, (int) ceil($secondsRemaining / 60)).' phút.',
            ])->onlyInput('email');
        }

        $field = filter_var($request->email, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $existingUser = User::where($field, $request->email)->first();
        $existingUser?->refreshLockIfExpired();

        if ($existingUser && !$existingUser->is_active) {
            return back()->withErrors([
                'email' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.',
            ])->onlyInput('email');
        }

        $userCreds = [$field => $request->email, 'password' => $request->password, 'is_active' => true];

        if (Auth::attempt($userCreds)) {
            RateLimiter::clear($attemptKey);
            $request->session()->regenerate();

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

    public function register(Request $request, RegistrationOtpDelivery $otpDelivery)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:phone', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'required_without:email', 'string', 'regex:/^[0-9]{10,11}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required_without' => 'Vui lòng nhập email hoặc số điện thoại.',
            'email.unique' => 'Email này đã được đăng ký tài khoản.',
            'phone.required_without' => 'Vui lòng nhập email hoặc số điện thoại.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'phone.regex' => 'Số điện thoại không đúng định dạng (10-11 chữ số).',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.mixed' => 'Mật khẩu phải có cả chữ hoa và chữ thường.',
            'password.numbers' => 'Mật khẩu phải có ít nhất một chữ số.',
            'password.symbols' => 'Mật khẩu phải có ít nhất một ký tự đặc biệt.',
            'password.confirmed' => 'Xác nhận mật khẩu không trùng khớp.',
        ]);

        $channel = ! empty($validated['email']) ? 'email' : 'sms';
        $destination = $channel === 'email'
            ? Str::lower(trim($validated['email']))
            : trim($validated['phone']);
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pending = PendingRegistration::updateOrCreate(
            ['destination' => $destination],
            [
                'channel' => $channel,
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'password_hash' => Hash::make($validated['password']),
                'otp_hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(max(1, (int) config('auth.registration_otp.expire_minutes', 3))),
            ]
        );

        try {
            $otpDelivery->send($channel, $destination, $otp);
        } catch (\Throwable $exception) {
            $pending->delete();
            report($exception);

            return back()->withErrors([
                $channel === 'email' ? 'email' : 'phone' => $exception->getMessage(),
            ])->withInput($request->except(['password', 'password_confirmation']));
        }

        $request->session()->put('pending_registration_id', $pending->id);

        return redirect()->route('register.otp.form')->with('status', 'Mã xác thực đã được gửi. Hãy nhập mã trong vòng 3 phút.');
    }

    public function showRegistrationOtp(Request $request)
    {
        $pending = PendingRegistration::find($request->session()->get('pending_registration_id'));
        if (! $pending) {
            return redirect()->route('register')->withErrors(['email' => 'Vui lòng đăng ký lại để nhận mã xác thực mới.']);
        }

        $destination = $pending->channel === 'email'
            ? preg_replace('/(^.).*(@.*$)/', '$1***$2', $pending->destination)
            : substr($pending->destination, 0, 3).'****'.substr($pending->destination, -3);

        return view('auth.verify-registration-otp', compact('pending', 'destination'));
    }

    public function verifyRegistrationOtp(Request $request)
    {
        $request->validate(['otp' => ['required', 'digits:6']], [
            'otp.required' => 'Vui lòng nhập mã OTP.',
            'otp.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
        ]);

        $pendingId = $request->session()->get('pending_registration_id');
        $result = DB::transaction(function () use ($pendingId, $request) {
            $pending = PendingRegistration::whereKey($pendingId)->lockForUpdate()->first();
            if (! $pending) return ['error' => 'Không tìm thấy yêu cầu đăng ký. Vui lòng đăng ký lại.'];
            if ($pending->expires_at->isPast()) return ['error' => 'Mã OTP đã hết hạn. Hãy yêu cầu gửi mã mới.'];
            $maxAttempts = max(1, (int) config('auth.registration_otp.max_attempts', 5));
            if ($pending->attempts >= $maxAttempts) return ['error' => 'Bạn đã nhập sai quá số lần cho phép. Hãy gửi lại mã OTP.'];
            if (! Hash::check($request->otp, $pending->otp_hash)) {
                $pending->increment('attempts');
                return ['error' => 'Mã OTP không đúng.'];
            }

            if (($pending->email && User::where('email', $pending->email)->exists()) || ($pending->phone && User::where('phone', $pending->phone)->exists())) {
                $pending->delete();
                return ['error' => 'Email hoặc số điện thoại này vừa được đăng ký. Vui lòng đăng nhập.'];
            }

            $user = User::create([
                'name' => $pending->name,
                'email' => $pending->email,
                'phone' => $pending->phone,
                'password' => $pending->password_hash,
                'role' => 'client',
                'email_verified_at' => $pending->channel === 'email' ? now() : null,
            ]);
            $pending->delete();
            return ['user' => $user];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['otp' => $result['error']]);
        }

        $request->session()->forget('pending_registration_id');
        Auth::login($result['user']);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Xác thực thành công. Tài khoản GoSport đã được tạo.');
    }

    public function resendRegistrationOtp(Request $request, RegistrationOtpDelivery $otpDelivery)
    {
        $pending = PendingRegistration::find($request->session()->get('pending_registration_id'));
        if (! $pending) return redirect()->route('register')->withErrors(['email' => 'Vui lòng đăng ký lại để nhận mã OTP.']);

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pending->forceFill([
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(max(1, (int) config('auth.registration_otp.expire_minutes', 3))),
        ])->save();

        try {
            $otpDelivery->send($pending->channel, $pending->destination, $otp);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['otp' => $exception->getMessage()]);
        }

        return back()->with('status', 'Mã OTP mới đã được gửi.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Đã đăng xuất tài khoản an toàn.');
    }
}
