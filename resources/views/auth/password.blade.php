@extends('layouts.main')
@section('title', 'Đặt lại mật khẩu')
@section('content')
<form method="POST" action="{{ route($token ? 'password.update' : 'password.email') }}" class="mx-auto my-12 max-w-md space-y-4 rounded-xl border bg-white p-6">
    @csrf
    <h1 class="text-xl font-bold">Đặt lại mật khẩu</h1>
    @if(session('status')) <p role="status">{{ session('status') }}</p> @endif
    @foreach($errors->all() as $error) <p role="alert">{{ $error }}</p> @endforeach
    <label class="block">Email đã đăng ký
        <input class="block w-full rounded border p-2" type="email" name="email" value="{{ old('email', request('email')) }}" autocomplete="email" required>
    </label>
    @if($token)
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="block">Mật khẩu mới (ít nhất 8 ký tự, gồm chữ và số)
            <input class="block w-full rounded border p-2" type="password" name="password" autocomplete="new-password" required>
        </label>
        <label class="block">Nhập lại mật khẩu
            <input class="block w-full rounded border p-2" type="password" name="password_confirmation" autocomplete="new-password" required>
        </label>
    @endif
    <button class="rounded bg-blue-700 px-4 py-2 text-white">{{ $token ? 'Lưu mật khẩu' : 'Gửi liên kết' }}</button>
</form>
@endsection
