@extends('layouts.main')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center bg-slate-50 px-4 py-12">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-lg">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-900">Xác thực tài khoản</h1>
            <p class="mt-2 text-sm text-slate-600">Nhập mã 6 chữ số đã gửi qua {{ $pending->channel === 'email' ? 'email' : 'SMS' }} tới <strong>{{ $destination }}</strong>.</p>
            <p class="mt-2 text-xs text-slate-500">Mã có hiệu lực đến {{ $pending->expires_at->format('H:i:s') }} (tối đa 3 phút).</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</div>
        @endif
        @error('otp')
            <div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</div>
        @enderror

        <form method="POST" action="{{ route('register.otp.verify') }}" class="space-y-4">
            @csrf
            <label for="otp" class="block text-sm font-semibold text-slate-700">Mã OTP</label>
            <input id="otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus class="w-full rounded-xl border border-slate-300 px-4 py-3 text-center text-2xl tracking-[0.5em] focus:border-blue-600 focus:outline-none" placeholder="••••••">
            <button class="w-full rounded-xl bg-blue-600 px-4 py-3 font-semibold text-white hover:bg-blue-700">Xác thực và tạo tài khoản</button>
        </form>

        <form method="POST" action="{{ route('register.otp.resend') }}" class="mt-4 text-center">
            @csrf
            <button class="text-sm font-semibold text-blue-600 hover:text-blue-700">Gửi mã OTP mới</button>
        </form>
    </div>
</div>
@endsection
