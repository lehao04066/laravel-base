<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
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

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{10,11}$/', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.unique' => 'Email này đã được đăng ký tài khoản.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'phone.regex' => 'Số điện thoại không đúng định dạng (10-11 chữ số).',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải từ 6 ký tự trở lên.',
            'password.confirmed' => 'Xác nhận mật khẩu không trùng khớp.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'client',
        ]);

        Auth::login($user);

        return redirect()->route('home')->with('success', 'Đăng ký tài khoản thành viên GoSport thành công!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Đã đăng xuất tài khoản an toàn.');
    }
}
