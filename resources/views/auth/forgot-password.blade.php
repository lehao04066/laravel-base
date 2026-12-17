@extends('layouts.main')

@section('title', 'Quên mật khẩu - GoSport')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xl">
        <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Khôi phục tài khoản</span>
        <h1 class="mt-2 font-headline text-2xl font-extrabold text-slate-900">Quên mật khẩu?</h1>
        <p class="mt-2 text-sm text-slate-500">Nhập email đã đăng ký. GoSport sẽ gửi liên kết đặt mật khẩu mới; liên kết có hiệu lực trong {{ $expireMinutes }} phút và chỉ dùng được một lần.</p>

        @if(session('status'))
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4" novalidate>
            @csrf
            <div>
                <label for="email" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none" placeholder="email@example.com">
                @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700">Gửi liên kết đặt lại mật khẩu</button>
        </form>

        <a href="{{ route('login') }}" class="mt-5 inline-block text-sm font-semibold text-slate-600 hover:text-blue-600">← Quay lại đăng nhập</a>
    </div>
</div>
@endsection
