@extends('layouts.main')
@section('title', 'Xác thực đăng ký')
@section('content')
<form method="post" action="{{ route('register.verify') }}" class="mx-auto my-12 max-w-md space-y-4 rounded-xl border p-6">
    @csrf
    <h1 class="text-xl font-bold">Xác thực email</h1>
    <p>Nhập mã 6 chữ số đã gửi đến {{ session('registration.email') }} trong 10 phút.</p>
    <label>Mã xác thực
        <input required name="code" autocomplete="one-time-code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" class="block w-full rounded border p-2">
    </label>
    @error('code') <p role="alert">{{ $message }}</p> @enderror
    <button class="rounded bg-blue-700 px-4 py-2 text-white">Xác thực tài khoản</button>
    <a href="{{ route('register') }}">Đăng ký lại</a>
</form>
@endsection
