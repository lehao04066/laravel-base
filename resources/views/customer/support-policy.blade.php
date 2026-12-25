@extends('layouts.main')

@section('title', ($policy?->title ?? 'Chính sách chăm sóc khách hàng').' - GoSport')

@section('content')
<main class="mx-auto min-h-[50vh] max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('support.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-700 hover:underline">
        <span class="material-symbols-outlined text-base">arrow_back</span>
        Về Trung tâm hỗ trợ
    </a>
    <article class="mt-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
        <p class="text-xs font-bold uppercase tracking-wider text-blue-600">GoSport · Trung tâm hỗ trợ</p>
        <h1 class="mt-2 font-headline text-3xl font-black text-slate-900">{{ $policy?->title ?? 'Chính sách chăm sóc khách hàng' }}</h1>
        @if($policy)
            @if($policy->summary)<p class="mt-4 text-lg leading-7 text-slate-600">{{ $policy->summary }}</p>@endif
            <div class="mt-7 whitespace-pre-line leading-8 text-slate-700">{{ $policy->content }}</div>
            <p class="mt-8 border-t border-slate-100 pt-4 text-xs text-slate-500">Cập nhật {{ optional($policy->published_at ?? $policy->updated_at)->format('d/m/Y') }}</p>
        @else
            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                <p class="font-bold">Chính sách đang được cập nhật</p>
                <p class="mt-1">Bạn vẫn có thể gửi yêu cầu trong Trung tâm hỗ trợ và theo dõi phản hồi tại đó.</p>
                <a href="{{ route('support.index') }}" class="mt-3 inline-flex items-center gap-1 font-bold text-blue-700 hover:underline">Gửi yêu cầu hỗ trợ <span class="material-symbols-outlined text-base">arrow_forward</span></a>
            </div>
        @endif
    </article>
</main>
@endsection
