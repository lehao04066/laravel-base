<!DOCTYPE html>
<html lang="vi" class="h-full bg-slate-50 text-slate-800">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GoSport - Nền Tảng Đặt Sân Cầu Lông Chuyên Nghiệp')</title>
    @stack('metadata')

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-headline { font-family: 'Space Grotesk', sans-serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            vertical-align: middle;
            line-height: 1;
        }
        .notification-menu-scroll {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .notification-menu-scroll::-webkit-scrollbar {
            display: none;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-full flex flex-col bg-[#F8FAFC]" x-data="{ mobileMenuOpen: false }">

    <!-- Top Navbar -->
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-18">
                <!-- Brand Logo -->
                <div class="flex min-w-0 items-center gap-3 xl:gap-5 2xl:gap-8">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 group">
                        <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-md shadow-blue-500/20 group-hover:scale-105 transition">
                            <svg aria-hidden="true" viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="15" cy="7" rx="4.1" ry="5.5" transform="rotate(38 15 7)"/><path d="m12.1 11.5-7.5 7.4m-1.4 1.4-1 1m4.7-4.6 2.2 2.2m-5.8-1.1 2.3 2.3m7.7-16 4.5 4.5m-6.3-2.5 5.7 5.7m-6.9-.4 5.1-5.1"/></svg>
                        </div>
                        <div>
                            <span class="font-headline font-bold text-2xl tracking-tight text-slate-900">Go<span class="text-blue-600">Sport</span></span>
                            <span class="block text-[10px] font-semibold text-slate-400 tracking-widest uppercase">Arena Booking</span>
                        </div>
                    </a>

                    <!-- Desktop Navigation Links -->
                    <nav class="hidden md:flex min-w-0 items-center gap-0.5 whitespace-nowrap text-[11px] xl:text-xs 2xl:text-sm font-semibold text-slate-600">
                        <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('home', 'explore', 'venues.*') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Khám Phá Sân</a>
                        @guest
                            <a href="{{ route('hub') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('hub*') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Cẩm Nang</a>
                            <a href="{{ route('about') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('about') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Giới Thiệu</a>
                            <a href="{{ route('faq') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('faq') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">FAQ</a>
                            <a href="{{ route('explore', ['favorites' => 1]) }}" class="px-3 py-2 rounded-lg {{ request()->boolean('favorites') ? 'text-rose-600 bg-rose-50 font-bold' : 'hover:text-rose-600 hover:bg-rose-50/50' }} transition">Sân Yêu Thích</a>
                        @endguest
                        <a href="{{ route('promotions.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('promotions.*') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Ưu Đãi & Voucher</a>
                        @auth
                            <a href="{{ route('hub') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('hub*') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Cẩm Nang</a>
                            <a href="{{ route('about') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('about') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Giới Thiệu</a>
                            <a href="{{ route('faq') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('faq') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">FAQ</a>
                            <a href="{{ route('matchmaking') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('matchmaking*') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Ghép Kèo</a>
                            <a href="{{ route('my-bookings') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('my-bookings*') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Đơn Đặt Của Tôi</a>
                            <a href="{{ route('support.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('support.*') ? 'text-blue-600 bg-blue-50 font-bold' : 'hover:text-blue-600 hover:bg-blue-50/50' }} transition">Hỗ Trợ</a>
                        @endauth
                    </nav>
                </div>

                <!-- Right Actions -->
                <div class="flex items-center gap-3">
                    @auth
                        @php
                            $headerNotificationQuery = Auth::user()->visibleNotifications();
                            $headerUnreadCount = (clone $headerNotificationQuery)->whereNull('read_at')->count();
                            $headerNotifications = (clone $headerNotificationQuery)->latest()->limit(12)->get();
                        @endphp

                        @if(Auth::user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="hidden sm:inline-flex items-center gap-1 px-2 xl:px-2.5 2xl:px-3.5 py-2 rounded-xl text-[10px] 2xl:text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-500/20 transition">
                                <span class="material-symbols-outlined text-base">admin_panel_settings</span>
                                <span>Khu Vực Quản Trị</span>
                            </a>
                        @endif

                        <!-- Notification Bell -->
                        <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                            <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="customer-notification-menu" aria-label="Thông báo"
                                    class="relative flex h-10 w-10 items-center justify-center rounded-full text-slate-600 transition hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                <span class="material-symbols-outlined text-[23px]">notifications</span>
                                @if($headerUnreadCount > 0)
                                    <span class="absolute right-0 top-0 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white">
                                        {{ $headerUnreadCount > 99 ? '99+' : $headerUnreadCount }}
                                    </span>
                                @endif
                            </button>

                            <div id="customer-notification-menu" x-cloak x-show="open" @click.outside="open = false" x-transition
                                 class="absolute right-0 z-[60] mt-2 w-72 max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                                <div class="flex items-center justify-between border-b border-slate-100 px-3 py-2.5">
                                    <div>
                                        <h2 class="text-xs font-bold text-slate-900">Thông báo</h2>
                                        <p class="text-[10px] text-slate-500">{{ $headerUnreadCount }} chưa đọc</p>
                                    </div>
                                    <a href="{{ route('inbox') }}" class="text-[11px] font-bold text-blue-700 hover:underline">Xem tất cả</a>
                                </div>
                                <div class="notification-menu-scroll max-h-40 divide-y divide-slate-100 overflow-y-auto overscroll-contain">
                                    @forelse($headerNotifications as $notification)
                                        <div class="px-3 py-2 {{ $notification->read_at ? 'bg-white' : 'bg-blue-50/70' }}">
                                            @if(($notification->data['event'] ?? null) === 'booking_confirmed' && !empty($notification->data['booking_id']))
                                                <form method="POST" action="{{ route('inbox.open', $notification->id) }}">
                                                    @csrf
                                                    <button type="submit" class="block w-full text-left">
                                                        <span class="line-clamp-2 block text-[11px] leading-snug {{ $notification->read_at ? 'font-medium text-slate-700' : 'font-bold text-slate-900' }}">{{ $notification->data['message'] ?? 'Bạn có thông báo mới.' }}</span>
                                                        <span class="mt-0.5 block text-[10px] font-semibold text-blue-700">Xem đơn đặt sân</span>
                                                    </button>
                                                </form>
                                            @else
                                                <p class="line-clamp-2 text-[11px] leading-snug {{ $notification->read_at ? 'font-medium text-slate-700' : 'font-bold text-slate-900' }}">{{ $notification->data['message'] ?? 'Bạn có thông báo mới.' }}</p>
                                            @endif
                                            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="mt-0.5 block text-[9px] text-slate-500">{{ $notification->created_at->diffForHumans() }}</time>
                                        </div>
                                    @empty
                                        <p class="px-3 py-6 text-center text-xs text-slate-500">Bạn chưa có thông báo.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- User Profile Menu -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="flex items-center gap-2 p-1.5 rounded-full hover:bg-slate-100 transition focus:outline-none">
                                <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-sm border-2 border-blue-600">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </div>
                                <span class="hidden lg:block text-sm font-semibold text-slate-800 pr-1">{{ Auth::user()->name }}</span>
                                <span class="material-symbols-outlined text-slate-400 text-sm">expand_more</span>
                            </button>

                            <div x-show="open" @click.outside="open = false" x-transition class="absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50">
                                <div class="px-4 py-3 border-b border-slate-100">
                                    <p class="text-xs text-slate-400 font-medium">Đăng nhập với tư cách</p>
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ Auth::user()->name }}</p>
                                    <span class="inline-block mt-1 px-2 py-0.5 text-[11px] font-semibold rounded-full {{ Auth::user()->isAdmin() ? 'bg-indigo-50 text-indigo-700' : 'bg-blue-50 text-blue-700' }}">
                                        {{ Auth::user()->isAdmin() ? 'Quản Trị Viên (Admin)' : 'Khách Hàng (Client)' }}
                                    </span>
                                </div>

                                <div class="py-1 text-sm font-medium text-slate-700">
                                    <a href="{{ route('my-bookings') }}" class="flex items-center gap-3 px-4 py-2 hover:bg-slate-50 transition">
                                        <span class="material-symbols-outlined text-slate-400 text-lg">confirmation_number</span>
                                        <span>Đơn đặt của tôi</span>
                                    </a>
                                    <a href="{{ route('profile.show') }}" class="flex items-center gap-3 px-4 py-2 hover:bg-blue-50 transition {{ request()->routeIs('profile.*') ? 'bg-blue-50 text-blue-700' : '' }}">
                                        <span class="material-symbols-outlined text-blue-600 text-lg">person</span>
                                        <span>Hồ sơ cá nhân</span>
                                    </a>
                                    <a href="{{ route('wallet.show') }}" class="flex items-center gap-3 px-4 py-2 hover:bg-amber-50 transition {{ request()->routeIs('wallet.*') ? 'bg-amber-50 text-amber-700' : '' }}">
                                        <span class="material-symbols-outlined text-amber-500 text-lg">account_balance_wallet</span>
                                        <span>Ví GoSport Pay</span>
                                    </a>
                                    <a href="{{ route('support.index') }}" class="flex items-center gap-3 px-4 py-2 hover:bg-blue-50 transition {{ request()->routeIs('support.*') ? 'bg-blue-50 text-blue-700' : '' }}"><span class="material-symbols-outlined text-blue-500 text-lg">support_agent</span><span>Hỗ trợ & khiếu nại</span></a>
                                    <a href="{{ route('explore', ['favorites' => 1]) }}" class="flex items-center gap-3 px-4 py-2 hover:bg-rose-50 transition {{ request()->boolean('favorites') ? 'bg-rose-50 text-rose-700' : '' }}">
                                        <span class="material-symbols-outlined text-rose-500 text-lg">favorite</span>
                                        <span>Sân yêu thích</span>
                                    </a>
                                    @if(Auth::user()->isAdmin())
                                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-2 text-indigo-600 hover:bg-indigo-50 font-semibold transition">
                                            <span class="material-symbols-outlined text-lg">admin_panel_settings</span>
                                            <span>Trang Quản Trị Admin &rarr;</span>
                                        </a>
                                    @endif
                                </div>

                                <div class="border-t border-slate-100 pt-1">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center gap-3 px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50 transition text-left">
                                            <span class="material-symbols-outlined text-lg">logout</span>
                                            <span>Đăng xuất</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="px-2 xl:px-3 2xl:px-4 py-2 rounded-xl text-xs 2xl:text-sm font-semibold text-slate-700 hover:bg-slate-100 transition whitespace-nowrap">
                            Đăng nhập
                        </a>
                        <a href="{{ route('register') }}" class="px-2 xl:px-3 2xl:px-4 py-2 rounded-xl text-xs 2xl:text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm shadow-blue-500/20 transition whitespace-nowrap">
                            Đăng ký
                        </a>
                    @endauth

                    <!-- Mobile Menu Toggle Button -->
                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100 transition focus:outline-none" aria-label="Menu">
                        <span class="material-symbols-outlined text-2xl" x-text="mobileMenuOpen ? 'close' : 'menu'">menu</span>
                    </button>
                </div>
            </div>

            <!-- Mobile Navigation Drawer -->
            <div x-show="mobileMenuOpen" x-transition class="md:hidden max-h-[calc(100vh-4.5rem)] overflow-y-auto overscroll-contain py-4 border-t border-slate-200 space-y-2">
                <a href="{{ route('home') }}" class="block px-3 py-2 rounded-xl text-sm font-bold text-blue-600 bg-blue-50">Khám Phá Sân</a>
                @guest
                    <a href="{{ route('hub') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">Cẩm Nang</a>
                    <a href="{{ route('about') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">Giới Thiệu</a>
                    <a href="{{ route('faq') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">FAQ</a>
                    <a href="{{ route('explore', ['favorites' => 1]) }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-rose-700 hover:bg-rose-50"><span class="material-symbols-outlined text-lg">favorite</span><span>Sân Yêu Thích</span></a>
                @endguest
                <a href="{{ route('promotions.index') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">Ưu Đãi & Voucher</a>
                @auth
                    <a href="{{ route('hub') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">Cẩm Nang</a>
                    <a href="{{ route('about') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">Giới Thiệu</a>
                    <a href="{{ route('faq') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">FAQ</a>
                    <a href="{{ route('matchmaking') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">Ghép Kèo</a>
                    <a href="{{ route('my-bookings') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50">Đơn Đặt Của Tôi</a>
                    <a href="{{ route('support.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-blue-700 hover:bg-blue-50"><span class="material-symbols-outlined text-lg">support_agent</span><span>Hỗ Trợ & Khiếu Nại</span></a>
                    <a href="{{ route('profile.show') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-blue-700 hover:bg-blue-50">
                        <span class="material-symbols-outlined text-lg">person</span><span>Hồ sơ cá nhân</span>
                    </a>
                    <a href="{{ route('wallet.show') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-amber-700 hover:bg-amber-50">
                        <span class="material-symbols-outlined text-lg">account_balance_wallet</span>
                        <span>Ví GoSport Pay</span>
                    </a>
                    @if(Auth::user()->isAdmin())
                        <div class="pt-2 border-t border-slate-100">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700">
                                <span class="material-symbols-outlined text-lg">admin_panel_settings</span>
                                <span>Khu Vực Quản Trị</span>
                            </a>
                        </div>
                    @endif
                @else
                    <div class="pt-2 border-t border-slate-100 flex gap-2">
                        <a href="{{ route('login') }}" class="flex-1 text-center py-2 rounded-xl text-sm font-semibold text-slate-700 bg-slate-100">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="flex-1 text-center py-2 rounded-xl text-sm font-bold text-white bg-blue-600">Đăng ký</a>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <!-- Global Alert Notifications -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
        @if(session('success'))
            <div class="p-4 mb-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 text-xl">check_circle</span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 mb-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 text-xl">error</span>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if(session('warning'))
            <div class="p-4 mb-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-sm flex items-center gap-3 shadow-sm" role="status">
                <span class="material-symbols-outlined text-amber-600 text-xl">warning</span>
                <span class="font-medium">{{ session('warning') }}</span>
            </div>
        @endif
    </div>

    <!-- Main Content Area -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 py-12 border-t border-slate-800 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="space-y-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center text-white">
                        <span class="material-symbols-outlined text-xl">sports_tennis</span>
                    </div>
                    <span class="font-headline font-bold text-xl text-white">Go<span class="text-blue-500">Sport</span></span>
                </div>
                <p class="text-xs leading-relaxed text-slate-400">Hệ thống quản lý và đặt sân cầu lông chuyên nghiệp. Tìm kiếm sân nhanh chóng, kiểm tra lịch trống chính xác và xác nhận đặt sân tiện lợi.</p>
                <div class="flex items-center gap-2 text-xs text-slate-300">
                    <span class="material-symbols-outlined text-sm text-blue-500">payments</span>
                    <span>Thanh toán trực tiếp tại sân</span>
                </div>
            </div>

            <div>
                <h4 class="font-bold text-sm text-white mb-4">Liên Kết Nhanh</h4>
                <ul class="space-y-2 text-xs">
                    @guest
                        <li><a href="{{ route('hub') }}" class="hover:text-white transition">Cẩm Nang</a></li>
                    @endguest
                    <li><a href="{{ route('home') }}" class="hover:text-white transition">Khám Phá Cụm Sân</a></li>
                    <li><a href="{{ route('terms') }}" class="hover:text-white transition">Điều Khoản Sử Dụng</a></li>
                    <li><a href="{{ route('customer-support-policy') }}" class="hover:text-white transition">Chính Sách Chăm Sóc Khách Hàng</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-white transition">Giới Thiệu</a></li>
                    <li><a href="{{ route('faq') }}" class="hover:text-white transition">Câu Hỏi Thường Gặp</a></li>
                    @auth
                        <li><a href="{{ route('hub') }}" class="hover:text-white transition">Cẩm Nang</a></li>
                        <li><a href="{{ route('matchmaking') }}" class="hover:text-white transition">Ghép Kèo</a></li>
                        <li><a href="{{ route('match-history.index') }}" class="hover:text-white transition">Lịch Sử Trận Đấu</a></li>
                        <li><a href="{{ route('my-bookings') }}" class="hover:text-white transition">Lịch Đặt Của Tôi</a></li>
                        <li><a href="{{ route('support.index') }}" class="hover:text-white transition">Hỗ Trợ & Khiếu Nại</a></li>
                        @if(Auth::user()->isAdmin())
                            <li><a href="{{ route('admin.dashboard') }}" class="hover:text-white transition text-indigo-400">Trang Quản Trị Admin</a></li>
                        @endif
                    @else
                        <li><a href="{{ route('login') }}" class="hover:text-white transition">Đăng Nhập Khách Hàng</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-white transition">Đăng Ký Tài Khoản</a></li>
                    @endauth
                </ul>
            </div>

            <div>
                <h4 class="font-bold text-sm text-white mb-4">Hỗ Trợ &amp; Liên Hệ</h4>
                <p class="text-xs mb-2"><span class="text-slate-300">Hotline:</span> 1900 6868 (06:00 - 23:00)</p>
                <p class="text-xs mb-2"><span class="text-slate-300">Email:</span> support@gosport.vn</p>
                <p class="text-xs"><span class="text-slate-300">Địa chỉ:</span> 26 Phạm Văn Đồng, Cầu Giấy, Hà Nội</p>
                <div class="mt-4 pt-4 border-t border-slate-800 text-[11px] text-slate-500">
                    &copy; {{ date('Y') }} GoSport Badminton System. All rights reserved.
                </div>
            </div>
        </div>
    </footer>

    @include('components.support-chat')
    @stack('scripts')
</body>
</html>
