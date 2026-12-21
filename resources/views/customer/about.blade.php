@extends('layouts.main')

@section('title', ($about?->title ?? 'Giới thiệu GoSport').' - GoSport')

@section('content')
<main class="mx-auto min-h-[50vh] max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        @if($about?->thumbnail)
            <img src="{{ $about->thumbnail }}" alt="{{ $about->title }}" class="max-h-[28rem] w-full object-cover">
        @endif
        <div class="p-6 sm:p-10">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Về GoSport</p>
            <h1 class="mt-2 text-3xl font-black text-slate-900">{{ $about?->title ?? 'Giới thiệu GoSport' }}</h1>
            @if($about)
                @if($about->summary)<p class="mt-4 text-lg leading-8 text-slate-600">{{ $about->summary }}</p>@endif
                <div class="mt-7 whitespace-pre-line leading-8 text-slate-700">{{ $about->content }}</div>
                <p class="mt-8 border-t border-slate-100 pt-4 text-xs text-slate-500">Cập nhật {{ optional($about->published_at ?? $about->updated_at)->format('d/m/Y') }}</p>
            @else
                <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Thông tin giới thiệu chưa được quản trị viên xuất bản.</p>
            @endif
        </div>
    </article>
</main>
@endsection
