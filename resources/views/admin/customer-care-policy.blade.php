@extends('layouts.admin')

@section('title', 'Chính sách chăm sóc khách hàng - GoSport')
@section('page_title', 'Chính sách chăm sóc khách hàng')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('success') }}</div>
    @endif
    @foreach($errors->all() as $error)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $error }}</div>
    @endforeach

    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
        Nội dung đã xuất bản sẽ hiển thị công khai tại
        <a class="font-bold underline" href="{{ route('customer-support-policy') }}" target="_blank">trang chính sách chăm sóc khách hàng</a>.
    </div>

    <form method="POST" action="{{ route('admin.customer-care-policy.update') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @method('PUT')

        <label class="block text-sm font-bold text-slate-700">Tiêu đề
            <input name="title" required maxlength="255" value="{{ old('title', $policy->title ?? 'Chính sách chăm sóc khách hàng') }}" class="mt-1 block w-full rounded-xl border-slate-300 text-sm">
        </label>

        <label class="block text-sm font-bold text-slate-700">Tóm tắt
            <textarea name="summary" rows="3" maxlength="4000" class="mt-1 block w-full rounded-xl border-slate-300 text-sm">{{ old('summary', $policy->summary) }}</textarea>
        </label>

        <label class="block text-sm font-bold text-slate-700">Nội dung chính sách
            <textarea name="content" rows="14" required class="mt-1 block w-full rounded-xl border-slate-300 text-sm">{{ old('content', $policy->content) }}</textarea>
        </label>

        <label class="block text-sm font-bold text-slate-700">Thời gian đăng
            <input type="datetime-local" name="published_at" value="{{ old('published_at', $policy->published_at?->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded-xl border-slate-300 text-sm">
            <span class="mt-1 block text-xs font-normal text-slate-500">Để trống để đăng ngay khi bật hiển thị.</span>
        </label>

        <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $policy->is_published)) class="rounded border-slate-300 text-blue-600">
            Hiển thị cho khách hàng
        </label>

        <div class="flex justify-end">
            <button class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700">Lưu chính sách</button>
        </div>
    </form>
</div>
@endsection
