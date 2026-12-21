@extends('layouts.main')
@section('title', 'Xác thực đăng ký')
@section('content')
<form method="post" action="{{ route('register.verify') }}" class="mx-auto my-12 max-w-md space-y-4 rounded-xl border p-6">
    @csrf
    <h1 class="text-xl font-bold">Xác thực email</h1>
    @if (config('mail.default') === 'log')
        <p>Email chưa được gửi đến hộp thư vì ứng dụng đang dùng chế độ ghi log. Khi chạy local, bạn có thể lấy mã từ log Laravel. Mã có hiệu lực trong 10 phút.</p>
    @else
        <p>Nhập mã 6 chữ số đã gửi đến {{ session('registration.email') }} trong 10 phút.</p>
    @endif
    @if(session('status'))<p role="status" class="rounded bg-emerald-50 p-2 text-emerald-700">{{ session('status') }}</p>@endif
    <label>Mã xác thực
        <input required name="code" autocomplete="one-time-code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" class="block w-full rounded border p-2">
    </label>
    @error('code') <p role="alert">{{ $message }}</p> @enderror
    <button class="rounded bg-blue-700 px-4 py-2 text-white">Xác thực tài khoản</button>
    <button type="submit" form="resend-registration" class="font-semibold text-blue-700">Gửi mã mới</button>
    <a href="{{ route('register') }}" class="text-slate-600">Đăng ký lại</a>
</form>
<form id="resend-registration" method="post" action="{{ route('register.otp.resend') }}" class="hidden">@csrf</form>
@endsection
