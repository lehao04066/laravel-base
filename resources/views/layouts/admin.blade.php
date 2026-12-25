<!DOCTYPE html>
<html lang="vi" class="h-full bg-slate-50 text-slate-800">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GoSport Admin - Trung Tâm Quản Trị Vận Hành Sân')</title>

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
        .admin-scrollbar-hidden {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .admin-scrollbar-hidden::-webkit-scrollbar {
            display: none;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-full flex bg-[#F8FAFC]" x-data="{ sidebarOpen: false }">

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div x-show="sidebarOpen" 
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false" 
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 lg:hidden"
         style="display: none;"></div>

    <!-- Admin Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="w-64 h-screen bg-slate-900 text-slate-300 flex-shrink-0 flex flex-col border-r border-slate-800 fixed lg:sticky lg:top-0 inset-y-0 left-0 z-50 transition-transform duration-300 ease-in-out">
        
        <!-- Logo -->
        <div class="h-18 flex items-center justify-between px-6 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-md shadow-blue-500/20">
                    <span class="material-symbols-outlined text-xl">sports_tennis</span>
                </div>
                <div>
                    <span class="font-headline font-bold text-xl text-white">Go<span class="text-blue-500">Sport</span></span>
                    <span class="block text-[10px] font-bold text-blue-400 tracking-wider uppercase">ADMIN PORTAL</span>
                </div>
            </div>

            <!-- Close button for mobile -->
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white p-1">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <!-- Navigation Menu -->
        <div class="admin-scrollbar-hidden flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">
            <div class="px-3 pb-1 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Tổng Quan</div>
            
            <!-- Dashboard Link -->
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">monitoring</span>
                <span>Báo Cáo &amp; Chỉ Số</span>
            </a>
            <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.reports.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">bar_chart</span>
                <span>Doanh Thu &amp; Lấp Đầy</span>
            </a>

            <div class="pt-4 px-3 pb-1 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Vận Hành Sân</div>

            <a href="{{ route('admin.venues.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.venues.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">stadium</span>
                <span>Cụm Sân &amp; Sân Con</span>
            </a>

            <a href="{{ route('admin.pricing.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.pricing.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">payments</span>
                <span>Giờ Mở Cửa &amp; Bảng Giá</span>
            </a>

            <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.bookings.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">confirmation_number</span>
                <span>Quản Lý Đơn Đặt Sân</span>
            </a>
            <a href="{{ route('admin.schedule.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.schedule.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">calendar_view_week</span>
                <span>Lịch Sân &amp; Cảnh Báo</span>
            </a>
            <a href="{{ route('staff.dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('staff.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">point_of_sale</span>
                <span>Quầy Đặt Sân Nhanh</span>
            </a>
            <a href="{{ route('admin.products.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.products.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">inventory_2</span>
                <span>Dịch Vụ &amp; Kho</span>
            </a>
            <a href="{{ route('admin.staff.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.staff.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">badge</span>
                <span>Nhân Viên &amp; Quyền</span>
            </a>

            <div class="pt-4 px-3 pb-1 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Người Dùng &amp; Quyền</div>

            <a href="{{ route('admin.crm.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.crm.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">loyalty</span>
                <span>CRM &amp; Hội Viên</span>
            </a>
            <a href="{{ route('admin.customer-care-policy.edit') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.customer-care-policy.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">support_agent</span>
                <span>CSKH &amp; Chính Sách</span>
            </a>
            @if(Auth::user()?->isSuperAdmin())
                <a class="block px-3 py-2 text-sm" href="{{ route('admin.content.index') }}">Nội dung và banner</a>
                <a href="{{ route('admin.policies.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.policies.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                    <span class="material-symbols-outlined text-base">policy</span>
                    <span>Chính sách chung</span>
                </a>
                <a href="{{ route('admin.managers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.managers.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                    <span class="material-symbols-outlined text-base">manage_accounts</span>
                    <span>Admin &amp; Khu Vực</span>
                </a>
                <a href="{{ route('admin.role-permissions.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.role-permissions.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                    <span class="material-symbols-outlined text-base">shield_person</span>
                    <span>Vai Trò &amp; Quyền</span>
                </a>
                <a href="{{ route('admin.accounts.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.accounts.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                    <span class="material-symbols-outlined text-base">manage_accounts</span>
                    <span>Quản Lý Tài Khoản</span>
                </a>
                <a href="{{ route('admin.catalog.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.catalog.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                    <span class="material-symbols-outlined text-base">category</span>
                    <span>Danh Mục Hệ Thống</span>
                </a>
                <a href="{{ route('admin.notification-templates.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.notification-templates.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                    <span class="material-symbols-outlined text-base">mail</span>
                    <span>Mẫu Thông Báo</span>
                </a>
            @endif

            <div class="pt-4 px-3 pb-1 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Tài Chính</div>

            <a href="{{ route('admin.refunds.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.refunds.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">currency_exchange</span>
                <span>Lịch Sử Hoàn Tiền</span>
            </a>
            <a href="{{ route('admin.debts.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.debts.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">account_balance_wallet</span>
                <span>Công Nợ</span>
            </a>
            <a href="{{ route('admin.activity-logs.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.activity-logs.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">history</span>
                <span>Nhật Ký Hoạt Động</span>
            </a>
            @if(Auth::user()?->isSuperAdmin())
                <a href="{{ route('admin.reconciliation.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.reconciliation.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                    <span class="material-symbols-outlined text-base">compare_arrows</span>
                    <span>Đối Soát Thanh Toán</span>
                </a>
            @endif

            <a href="{{ route('admin.vouchers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.vouchers.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">confirmation_number</span>
                <span>Kho Voucher</span>
            </a>

            <div class="pt-4 px-3 pb-1 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Kiểm Duyệt &amp; Hỗ Trợ</div>

            <a href="{{ route('admin.reviews.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.reviews.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}">
                <span class="material-symbols-outlined text-base">rate_review</span>
                <span>Đánh Giá &amp; CSKH</span>
            </a>

            <a href="{{ route('admin.complaints.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.complaints.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25' : 'hover:bg-slate-800 hover:text-white text-slate-400' }}"><span class="material-symbols-outlined text-base">support_agent</span><span>Khiếu Nại & Hỗ Trợ</span></a>

            <div class="pt-4 px-3 pb-1 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Khác</div>

            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:bg-slate-800 hover:text-white transition">
                <span class="material-symbols-outlined text-base text-emerald-400">open_in_new</span>
                <span>Xem Trang Khách Hàng</span>
            </a>
        </div>

        <!-- Sidebar Bottom: Admin User Info & Logout -->
        <div class="p-4 border-t border-slate-800 bg-slate-900/50">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-full bg-indigo-600 text-white font-bold flex items-center justify-center text-sm shrink-0">
                        A
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-white truncate">{{ Auth::user()->name ?? 'Admin' }}</p>
                        <p class="text-[10px] text-slate-400 truncate">{{ Auth::user()->email ?? 'admin@gosport.vn' }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Đăng xuất" class="p-1.5 text-slate-400 hover:text-rose-400 transition">
                        <span class="material-symbols-outlined text-xl">logout</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- Top Header Bar -->
        <header class="h-18 bg-white border-b border-slate-200 px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30 shadow-xs">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                    <span class="material-symbols-outlined text-2xl">menu</span>
                </button>
                <h2 class="text-base sm:text-lg font-bold text-slate-900 font-headline">
                    @yield('page_title', 'GoSport Quản Trị')
                </h2>
            </div>

            <div class="flex items-center gap-3">
                {{-- Cập nhật chuông thông báo đơn mới / đơn hủy trong tối đa khoảng 5 giây --}}
                <div x-data="adminNotifications()" x-init="load(); setInterval(() => { if (document.visibilityState === 'visible') load() }, 5000)" class="relative">
                    <button type="button" @click="open = !open" class="relative p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                        <span class="material-symbols-outlined text-2xl">notifications</span>
                        <span x-show="unread > 0" x-text="unread" class="absolute -top-0.5 -right-0.5 min-w-5 rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white" style="display: none;"></span>
                    </button>
                    <div x-show="open" @click.outside="open = false" class="absolute right-0 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl" style="display: none;">
                        <div class="mb-2 flex items-center justify-between">
                            <b class="text-sm">Thông báo</b>
                            <button type="button" @click="markRead()" class="text-xs font-bold text-blue-600">Đánh dấu đã đọc</button>
                        </div>
                        <div class="admin-scrollbar-hidden max-h-40 overflow-y-auto overscroll-contain">
                            <template x-for="item in items" :key="item.id">
                                <a :href="item.booking_id ? '{{ url('admin/bookings') }}/' + item.booking_id : '#'" class="block rounded-lg px-2 py-1.5 text-xs hover:bg-slate-50" :class="item.read ? 'text-slate-500' : 'font-bold text-slate-900'">
                                    <span x-text="item.message"></span> <span class="text-slate-400" x-text="'· ' + item.time"></span>
                                </a>
                            </template>
                        </div>
                        <p x-show="items.length === 0" class="text-xs text-slate-400">Chưa có thông báo.</p>
                    </div>
                </div>

                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 border border-slate-200 transition">
                    <span class="material-symbols-outlined text-base">visibility</span>
                    <span class="hidden sm:inline">Trang Chủ</span>
                </a>

                <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs">
                    {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
                </div>
            </div>
        </header>

        <!-- Main Body Area -->
        <main class="admin-scrollbar-hidden flex-1 p-4 sm:p-8 overflow-y-auto">
            @if(session('success'))
                <div class="p-4 mb-6 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-3 shadow-sm">
                    <span class="material-symbols-outlined text-emerald-600 text-xl">check_circle</span>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            @endif

            @if(session('warning'))
                <div class="p-4 mb-6 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-sm flex items-center gap-3 shadow-sm" role="status">
                    <span class="material-symbols-outlined text-amber-600 text-xl">warning</span>
                    <span class="font-medium">{{ session('warning') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 mb-6 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-3 shadow-sm">
                    <span class="material-symbols-outlined text-rose-600 text-xl">error</span>
                    <span class="font-medium">{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any() && !request()->routeIs('admin.venues.*'))
                <div class="p-4 mb-6 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-sm space-y-1">
                    <div class="font-bold flex items-center gap-1">
                        <span class="material-symbols-outlined text-base">warning</span> Có lỗi xảy ra:
                    </div>
                    <ul class="list-disc pl-5 text-xs">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function adminNotifications() {
            return {
                open: false,
                unread: 0,
                items: [],
                async load() {
                    const response = await fetch(@js(route('admin.notifications.index')), { headers: { Accept: 'application/json' } });
                    if (!response.ok) return;
                    const data = await response.json();
                    this.unread = data.unread_count;
                    this.items = data.items;
                },
                async markRead() {
                    await fetch(@js(route('admin.notifications.read')), {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    });
                    this.load();
                },
            };
        }
    </script>
    @stack('scripts')
</body>
</html>
