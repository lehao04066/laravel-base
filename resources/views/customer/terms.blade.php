@extends('layouts.main')

@section('title', ($terms?->title ?? 'Điều khoản sử dụng').' - GoSport')

@section('content')
<main class="mx-auto min-h-[50vh] max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
        <p class="text-xs font-bold uppercase tracking-wider text-blue-600">GoSport</p>
        <h1 class="mt-2 text-3xl font-black text-slate-900">{{ $terms?->title ?? 'Điều khoản sử dụng' }}</h1>
        @if($terms)
            @if($terms->summary)<p class="mt-4 text-lg text-slate-600">{{ $terms->summary }}</p>@endif
            <div class="mt-7 whitespace-pre-line leading-8 text-slate-700">{{ $terms->content }}</div>
            <p class="mt-8 border-t border-slate-100 pt-4 text-xs text-slate-500">Cập nhật {{ optional($terms->published_at ?? $terms->updated_at)->format('d/m/Y') }}</p>
        @else
            <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Điều khoản chưa được quản trị viên cấu hình. Vui lòng quay lại sau.</p>
        @endif
    </article>
</main>
@endsection
