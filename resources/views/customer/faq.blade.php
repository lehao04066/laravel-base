@extends('layouts.main')

@section('title', 'Câu hỏi thường gặp - GoSport')

@section('content')
<main class="mx-auto min-h-[50vh] max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <header class="mb-8 text-center">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-blue-600">GoSport hỗ trợ</p>
        <h1 class="mt-2 text-3xl font-black text-slate-900 sm:text-4xl">Câu hỏi thường gặp</h1>
        <p class="mx-auto mt-3 max-w-2xl text-sm leading-6 text-slate-600">Thông tin về tài khoản, đặt sân và thanh toán.</p>
    </header>

    <section class="space-y-3" aria-label="Danh sách câu hỏi thường gặp">
        @forelse($faqs as $faq)
            <details class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-slate-900">
                    <span>{{ $faq->title }}</span>
                    <span aria-hidden="true" class="text-xl text-blue-600 transition group-open:rotate-45">+</span>
                </summary>
                @if($faq->summary)<p class="mt-3 font-medium text-slate-600">{{ $faq->summary }}</p>@endif
                <div class="mt-3 whitespace-pre-line border-t border-slate-100 pt-3 leading-7 text-slate-700">{{ $faq->content }}</div>
            </details>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                <h2 class="font-bold text-slate-800">Chưa có câu hỏi được xuất bản</h2>
                <p class="mt-2 text-sm text-slate-500">Các câu trả lời sẽ xuất hiện tại đây sau khi quản trị viên bật hiển thị.</p>
            </div>
        @endforelse
    </section>
</main>
@endsection
