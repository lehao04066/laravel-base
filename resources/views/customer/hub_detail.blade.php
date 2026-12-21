@extends('layouts.main')

@section('title', $post->title . ' - GoSport')

@push('metadata')
    <meta name="description" content="{{ $post->summary }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $post->title }}">
    <meta property="og:description" content="{{ $post->summary }}">
    <meta property="og:image" content="{{ $coverUrl }}">
@endpush

@push('styles')
<style>
    .handbook-content { color: #475569; font-size: 1.04rem; line-height: 1.9; }
    .handbook-content h1, .handbook-content h2, .handbook-content h3 { color: #0f172a; font-family: 'Space Grotesk', sans-serif; line-height: 1.3; font-weight: 700; }
    .handbook-content h1 { font-size: 1.8rem; margin: 2.5rem 0 1rem; }
    .handbook-content h2 { font-size: 1.45rem; margin: 2.35rem 0 .8rem; padding-top: .3rem; }
    .handbook-content h3 { font-size: 1.1rem; margin: 1.6rem 0 .55rem; }
    .handbook-content p { margin: 1rem 0; }
    .handbook-content ul, .handbook-content ol { margin: 1rem 0; padding-left: 1.5rem; }
    .handbook-content ul { list-style: disc; }
    .handbook-content ol { list-style: decimal; }
    .handbook-content li { padding-left: .25rem; margin: .45rem 0; }
    .handbook-content li::marker { color: #2563eb; font-weight: 700; }
    .handbook-content strong { color: #172554; }
    .handbook-content blockquote { margin: 1.5rem 0; border-left: 4px solid #2563eb; border-radius: 0 1rem 1rem 0; background: #eff6ff; padding: 1rem 1.25rem; color: #1e3a8a; }
    .handbook-content blockquote p { margin: 0; }
    .handbook-content hr { margin: 2rem 0; border-color: #e2e8f0; }
    @media (max-width: 640px) { .handbook-content { font-size: 1rem; } .handbook-content h2 { font-size: 1.3rem; } }
</style>
@endpush

@section('content')
<main class="min-h-screen bg-[#f4f7fb] pb-16">
    <section class="relative overflow-hidden bg-slate-950 text-white">
        <div class="absolute -right-24 -top-40 h-[30rem] w-[30rem] rounded-full bg-blue-600/25 blur-3xl"></div>
        <div class="absolute -bottom-48 left-1/4 h-96 w-96 rounded-full bg-cyan-500/10 blur-3xl"></div>
        <div class="relative mx-auto max-w-7xl px-4 pb-14 pt-7 sm:px-6 sm:pb-20 lg:px-8">
            <nav aria-label="Đường dẫn" class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400 sm:text-sm">
                <a href="{{ route('hub') }}" class="transition hover:text-white">Cẩm nang</a>
                <span aria-hidden="true">/</span>
                <span class="max-w-[65vw] truncate text-slate-200">{{ $post->category?->name ?? 'Bài viết' }}</span>
            </nav>

            <div class="mx-auto mt-12 max-w-4xl text-center sm:mt-16">
                <span class="inline-flex items-center gap-2 rounded-full border border-blue-300/20 bg-blue-400/10 px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-[.16em] text-blue-200">
                    <span aria-hidden="true" class="text-sm">🏸</span>
                    {{ $post->category?->name ?? 'Cẩm nang GoSport' }}
                </span>
                <h1 class="mt-6 font-headline text-3xl font-extrabold leading-[1.12] tracking-tight sm:text-5xl lg:text-6xl">{{ $post->title }}</h1>
                @if($post->summary)
                    <p class="mx-auto mt-6 max-w-3xl text-base leading-7 text-slate-300 sm:text-lg sm:leading-8">{{ $post->summary }}</p>
                @endif
                <div class="mt-8 flex flex-wrap items-center justify-center gap-x-5 gap-y-3 text-xs font-semibold text-slate-400 sm:text-sm">
                    <span class="inline-flex items-center gap-2"><span aria-hidden="true">◷</span>{{ optional($post->published_at ?? $post->created_at)->format('d/m/Y') }}</span>
                    <span class="hidden h-1 w-1 rounded-full bg-slate-600 sm:block"></span>
                    <span class="inline-flex items-center gap-2"><span aria-hidden="true">◴</span>{{ $readingMinutes }} phút đọc</span>
                    <span class="hidden h-1 w-1 rounded-full bg-slate-600 sm:block"></span>
                    <span class="inline-flex items-center gap-2"><span aria-hidden="true">✎</span>Ban biên tập GoSport</span>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto -mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">
        <figure class="relative isolate overflow-hidden rounded-3xl border-4 border-white bg-slate-900 shadow-[0_24px_70px_-35px_rgba(15,23,42,.5)]">
            <picture class="block">
                @if($mobileCoverUrl)
                    <source media="(max-width: 639px)" srcset="{{ $mobileCoverUrl }}" type="image/svg+xml">
                @endif
                <img src="{{ $coverUrl }}" alt="{{ $post->title }}" fetchpriority="high" decoding="async" sizes="(max-width: 639px) calc(100vw - 40px), (max-width: 1279px) calc(100vw - 56px), 1216px" class="aspect-[4/3] w-full object-cover object-center sm:aspect-[16/7]">
            </picture>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/45 via-transparent to-transparent"></div>
            <figcaption class="absolute bottom-4 left-5 right-5 text-xs font-medium text-white/90 sm:bottom-6 sm:left-8 sm:right-8 sm:text-sm">Cẩm nang kỹ thuật dành cho người chơi cầu lông phong trào</figcaption>
        </figure>

        <div class="mx-auto mt-8 grid max-w-6xl gap-6 lg:grid-cols-[minmax(0,1fr)_280px] lg:items-start lg:gap-8">
            <article class="min-w-0 rounded-3xl border border-slate-200/80 bg-white px-5 py-7 shadow-sm sm:px-9 sm:py-10 lg:px-12">
                <div class="mb-8 flex items-start gap-4 rounded-2xl border border-blue-100 bg-blue-50/70 p-4 sm:p-5">
                    <span aria-hidden="true" class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white font-bold text-blue-600 shadow-sm">✓</span>
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-blue-700">Điểm cần nhớ</p>
                        <p class="mt-1 text-sm leading-6 text-slate-700">Smash mạnh đến từ chuỗi phát lực toàn thân, thời điểm tiếp xúc và khả năng hồi vị. Tốc độ cụ thể còn tùy thể trạng, kỹ thuật và thiết bị đo.</p>
                    </div>
                </div>

                <div class="handbook-content">{!! $contentHtml !!}</div>

                <div class="mt-10 border-t border-slate-100 pt-6">
                    <a href="{{ route('hub') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                        <span aria-hidden="true" class="text-lg">←</span> Xem thêm cẩm nang
                    </a>
                </div>
            </article>

            <aside class="space-y-5 lg:sticky lg:top-24">
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-lg">🏸</span>
                        <div><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Thực hành</p><h2 class="font-headline text-lg font-bold text-slate-900">Tập có mục tiêu</h2></div>
                    </div>
                    <p class="mt-4 text-sm leading-6 text-slate-600">Chọn một khung giờ phù hợp để luyện kỹ thuật và theo dõi tiến bộ qua từng buổi.</p>
                    <a href="{{ route('home') }}" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-extrabold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700">
                        Tìm sân tập <span aria-hidden="true" class="text-lg">→</span>
                    </a>
                </section>

                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Trong bài viết</p>
                    <ul class="mt-4 space-y-3 text-sm leading-5 text-slate-600">
                        <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600"></span>Phát lực từ chân, hông và thân người</li>
                        <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600"></span>Điểm tiếp xúc và cách siết tay cầm</li>
                        <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600"></span>Bài tập tiến bộ và lỗi thường gặp</li>
                    </ul>
                </section>
            </aside>
        </div>

        @if($relatedPosts->isNotEmpty())
            <section class="mx-auto mt-14 max-w-6xl">
                <div class="mb-5 flex items-end justify-between gap-4">
                    <div><p class="text-xs font-extrabold uppercase tracking-[.16em] text-blue-600">Đọc tiếp</p><h2 class="mt-1 font-headline text-2xl font-extrabold text-slate-900 sm:text-3xl">Có thể bạn quan tâm</h2></div>
                    <a href="{{ route('hub') }}" class="hidden text-sm font-bold text-blue-700 hover:text-blue-900 sm:inline-flex sm:items-center sm:gap-1">Tất cả bài viết <span aria-hidden="true" class="text-base">→</span></a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($relatedPosts as $related)
                        <a href="{{ route('hub.show', $related->slug) }}" class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:border-blue-200 hover:shadow-lg">
                            <div class="aspect-[16/9] overflow-hidden bg-slate-100"><img src="{{ $related->thumbnail ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=900&auto=format&fit=crop&q=80' }}" alt="{{ $related->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105"></div>
                            <div class="p-5"><p class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600">{{ $related->category?->name ?? 'Cẩm nang' }}</p><h3 class="mt-2 line-clamp-2 font-headline text-base font-bold leading-6 text-slate-900">{{ $related->title }}</h3><p class="mt-3 inline-flex items-center gap-1 text-xs font-extrabold text-blue-700">Đọc bài <span aria-hidden="true" class="text-base transition group-hover:translate-x-1">→</span></p></div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</main>
@endsection
