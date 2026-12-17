@extends('layouts.main')

@section('title', 'Đặt lại mật khẩu - GoSport')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xl">
        <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Bảo mật tài khoản</span>
        <h1 class="mt-2 font-headline text-2xl font-extrabold text-slate-900">Đặt mật khẩu mới</h1>
        <p class="mt-2 text-sm text-slate-500">Liên kết chỉ dùng một lần và hết hạn sau {{ $expireMinutes }} phút kể từ lúc gửi.</p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label for="email" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none" placeholder="email@example.com">
                @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-700">Mật khẩu mới</label>
                <input id="password" type="password" name="password" autocomplete="new-password" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none" placeholder="Ít nhất 8 ký tự, có hoa, thường, số và ký tự đặc biệt">
                <p class="mt-1 text-xs text-slate-500">Mật khẩu cần có chữ hoa, chữ thường, số và ký tự đặc biệt.</p>
                @error('password')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-700">Xác nhận mật khẩu</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none" placeholder="Nhập lại mật khẩu mới">
            </div>
            <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700">Lưu mật khẩu mới</button>
        </form>
    </div>
</div>
@endsection
