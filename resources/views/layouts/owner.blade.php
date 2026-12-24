<!doctype html>
<html lang="vi" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GoSport Owner')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>body{font-family:'Plus Jakarta Sans',sans-serif}.font-headline{font-family:'Space Grotesk',sans-serif}.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;display:inline-block;vertical-align:middle;line-height:1}</style>
</head>
<body class="min-h-full bg-slate-950">
    <header class="border-b border-slate-800 bg-slate-900 px-4 py-4 sm:px-8">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4">
            <a href="{{ route('owner.dashboard') }}" class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl bg-amber-500 text-slate-950"><span class="material-symbols-outlined">storefront</span></span><span><b class="font-headline text-xl">Go<span class="text-amber-400">Sport</span></b><small class="block text-[9px] font-bold tracking-[.2em] text-slate-400">OWNER CENTER</small></span></a>
            <div class="flex items-center gap-2 sm:gap-3">
                <nav class="flex items-center gap-1">
                    <a href="{{ route('owner.dashboard') }}" class="rounded-lg px-3 py-2 text-xs font-bold {{ request()->routeIs('owner.dashboard') ? 'bg-slate-800 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">Trang chủ</a>
                    <a href="{{ route('owner.refund-policies.index') }}" class="rounded-lg px-3 py-2 text-xs font-bold {{ request()->routeIs('owner.refund-policies.*') || request()->routeIs('owner.venues.cancellation-policies.*') ? 'bg-amber-400/15 text-amber-300' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">Chính sách hoàn tiền</a>
                </nav>
                <span class="hidden rounded-full border border-amber-400/30 bg-amber-400/10 px-3 py-1.5 text-xs font-bold text-amber-300 sm:inline-flex">Chủ sân</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-xl border border-slate-700 px-3 py-2 text-xs font-bold text-slate-300 hover:bg-slate-800">Đăng xuất</button></form>
            </div>
        </div>
    </header>
    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-8">@if(session('success'))<div class="mb-5 rounded-2xl border border-emerald-400/30 bg-emerald-400/10 p-4 text-sm font-semibold text-emerald-300">{{ session('success') }}</div>@endif @yield('content')</main>
</body>
</html>
