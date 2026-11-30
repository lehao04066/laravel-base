<!DOCTYPE html>
<html lang="vi" class="h-full bg-slate-100 text-slate-800">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GoSport FrontDesk')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>body{font-family:'Plus Jakarta Sans',sans-serif}.font-headline{font-family:'Space Grotesk',sans-serif}.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;display:inline-block;vertical-align:middle;line-height:1}</style>
    @stack('styles')
</head>
<body class="min-h-full flex flex-col bg-slate-100">
    <header class="sticky top-0 z-40 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 shadow-sm sm:px-6">
        <div class="flex items-center gap-4 sm:gap-6">
            <a href="{{ route('staff.dashboard') }}" class="flex items-center gap-2"><span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-600 text-white"><span class="material-symbols-outlined">sports_tennis</span></span><span><b class="font-headline text-lg text-slate-900">Go<span class="text-emerald-600">Staff</span></b><small class="block text-[9px] font-bold tracking-wider text-slate-400">FRONT DESK</small></span></a>
            <div class="hidden items-center rounded-xl bg-slate-100 p-1 text-xs font-semibold sm:flex"><a href="{{ route('staff.dashboard') }}" class="rounded-lg bg-white px-3 py-1.5 text-emerald-700 shadow-sm">Điều phối sân</a><span class="px-3 py-1.5 text-slate-400">Thu ngân & Check-in</span></div>
        </div>
        <div class="flex items-center gap-2 sm:gap-3"><span class="hidden rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 md:inline-flex"><span class="mr-2 h-2 w-2 rounded-full bg-emerald-500"></span>Ca trực đang hoạt động</span><a href="{{ route('home') }}" class="rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200">Trang chủ</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-xl p-2 text-slate-400 hover:bg-slate-100 hover:text-rose-600" title="Đăng xuất"><span class="material-symbols-outlined">logout</span></button></form></div>
    </header>
    <main class="flex-1 p-4 sm:p-6">@if(session('success'))<div class="mb-4 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800"><span class="material-symbols-outlined">check_circle</span>{{ session('success') }}</div>@endif @if(session('error'))<div class="mb-4 flex items-center gap-2 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800"><span class="material-symbols-outlined">error</span>{{ session('error') }}</div>@endif @if($errors->any())<div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ $errors->first() }}</div>@endif @yield('content')</main>
    @stack('scripts')
</body>
</html>
