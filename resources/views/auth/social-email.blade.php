<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Xác minh email | GoSport</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center p-4">
    <main class="w-full max-w-md rounded-2xl bg-white p-7 shadow-lg">
        <h1 class="text-2xl font-bold text-slate-900">Xác minh email để ghép tài khoản</h1>
        <p class="mt-2 text-sm text-slate-600">Zalo không cung cấp email đã xác minh trong hồ sơ đăng nhập. Nhập email GoSport của bạn; chúng tôi gửi mã OTP để xác nhận đúng chủ tài khoản trước khi ghép.</p>

        @if (session('status'))
            <p class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</p>
        @endif

        @if (session('pending_social_identity.otp_hash'))
            <form method="POST" action="{{ route('social.email.verify') }}" class="mt-6 space-y-3">
                @csrf
                <label class="block text-sm font-semibold text-slate-700" for="otp">Mã OTP gửi đến {{ session('pending_social_identity.email') }}</label>
                <input id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="6 chữ số">
                @error('otp')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                <button class="w-full rounded-lg bg-blue-600 px-4 py-2.5 font-semibold text-white">Xác minh và tiếp tục</button>
            </form>
        @else
            <form method="POST" action="{{ route('social.email.send') }}" class="mt-6 space-y-3">
                @csrf
                <label class="block text-sm font-semibold text-slate-700" for="email">Email GoSport</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="ban@example.com">
                @error('email')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                <button class="w-full rounded-lg bg-blue-600 px-4 py-2.5 font-semibold text-white">Gửi mã xác minh</button>
            </form>
        @endif

        <a href="{{ route('login') }}" class="mt-5 block text-center text-sm font-semibold text-slate-600">Quay lại đăng nhập</a>
    </main>
</body>
</html>
