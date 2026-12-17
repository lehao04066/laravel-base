<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

class PasswordResetController extends Controller
{
    public function showRequestForm()
    {
        return view('auth.forgot-password', [
            'expireMinutes' => $this->expireMinutes(),
        ]);
    }

    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Vui lòng nhập email đã đăng ký.',
            'email.email' => 'Email không đúng định dạng.',
        ]);

        if (config('mail.default') === 'log') {
            return back()->withInput()->withErrors([
                'email' => 'Ứng dụng chưa cấu hình gửi email thật (MAIL_MAILER đang là log). Hãy cấu hình SMTP trong .env rồi thử lại.',
            ]);
        }

        try {
            $status = Password::sendResetLink($validated);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'email' => 'Chưa gửi được email đặt lại mật khẩu. Vui lòng thử lại sau.',
            ]);
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors([
                'email' => 'Bạn vừa yêu cầu gửi liên kết. Vui lòng đợi một phút rồi thử lại.',
            ]);
        }

        // Keep the response the same whether or not the email belongs to an account.
        return back()->with('status', 'Nếu email đã đăng ký, GoSport sẽ gửi liên kết đặt lại mật khẩu. Liên kết chỉ dùng một lần và hết hạn sau '.$this->expireMinutes().' phút.');
    }

    public function showResetForm(Request $request, string $token)
    {
        $email = $request->query('email');
        $user = $email ? User::where('email', $email)->first() : null;

        if (! $user || ! Password::broker()->tokenExists($user, $token)) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Liên kết đã hết hạn hoặc đã được sử dụng. Vui lòng yêu cầu liên kết mới.',
            ]);
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
            'expireMinutes' => $this->expireMinutes(),
        ]);
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'email.required' => 'Vui lòng nhập email nhận liên kết đặt lại.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.confirmed' => 'Xác nhận mật khẩu không trùng khớp.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.mixed' => 'Mật khẩu phải có cả chữ hoa và chữ thường.',
            'password.numbers' => 'Mật khẩu phải có ít nhất một chữ số.',
            'password.symbols' => 'Mật khẩu phải có ít nhất một ký tự đặc biệt.',
        ]);

        $status = Password::reset($validated, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.');
        }

        $message = $status === Password::INVALID_TOKEN
            ? 'Liên kết đã hết hạn hoặc đã được sử dụng. Vui lòng yêu cầu liên kết mới.'
            : 'Không tìm thấy tài khoản khớp với email này.';

        return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
    }

    private function expireMinutes(): int
    {
        $broker = (string) config('auth.defaults.passwords', 'users');

        return max(1, (int) config('auth.passwords.'.$broker.'.expire', 3));
    }
}
