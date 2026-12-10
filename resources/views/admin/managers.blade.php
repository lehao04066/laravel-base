@extends('layouts.admin')

@section('title', 'Quản lý Admin khu vực - GoSport')
@section('page_title', 'Quản lý Admin khu vực')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Superadmin</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Phân quyền theo cụm sân</h1>
            <p class="mt-1 text-sm text-slate-500">Mỗi admin chỉ nhìn thấy và quản lý các cụm sân được phân công.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700">
            <span class="material-symbols-outlined text-base">admin_panel_settings</span>
            Superadmin quản lý toàn hệ thống
        </span>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-5 flex items-center gap-3 border-b border-slate-100 pb-4">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-blue-50 text-blue-600"><span class="material-symbols-outlined">person_add</span></span>
            <div>
                <h2 class="font-bold text-lg text-slate-900">Thêm admin khu vực</h2>
                <p class="text-xs text-slate-500">Tạo tài khoản và chọn các cụm sân admin được phép quản lý.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.managers.store') }}" class="grid grid-cols-1 gap-5 lg:grid-cols-2" novalidate>
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Họ tên</label>
                <input type="text" name="name" value="{{ old('name') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                @error('name')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Email đăng nhập</label>
                <input type="text" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Số điện thoại</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                @error('phone')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Mật khẩu</label>
                <input type="password" name="password" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                @error('password')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Xác nhận mật khẩu</label>
                <input type="password" name="password_confirmation" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
            </div>
            <div class="lg:col-span-2">
                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-700">Cụm sân được quản lý</p>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse($venues as $venue)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 hover:border-blue-300 hover:bg-blue-50">
                            <input type="checkbox" name="venue_ids[]" value="{{ $venue->id }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" @checked(in_array($venue->id, old('venue_ids', [])))>
                            <span class="truncate">{{ $venue->name }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">Chưa có cụm sân để phân công.</p>
                    @endforelse
                </div>
                @error('venue_ids')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end lg:col-span-2">
                <button class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-md shadow-blue-500/20 transition hover:bg-blue-700">
                    <span class="material-symbols-outlined text-base">person_add</span>
                    Tạo admin khu vực
                </button>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6">
            <h2 class="font-bold text-lg text-slate-900">Danh sách admin khu vực</h2>
            <p class="mt-1 text-xs text-slate-500">Có thể cập nhật lại phạm vi cụm sân bất cứ lúc nào.</p>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($admins as $admin)
                @php($assignedVenueIds = $assignments[$admin->id] ?? [])
                <form method="POST" action="{{ route('admin.managers.update', $admin) }}" class="grid grid-cols-1 gap-5 p-6 xl:grid-cols-[1fr_2fr_auto] xl:items-end" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Admin</label>
                            <input type="text" name="name" value="{{ old('name', $admin->name) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        </div>
                        <div>
                            <input type="text" name="email" value="{{ old('email', $admin->email) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        </div>
                        <div>
                            <input type="text" name="phone" value="{{ old('phone', $admin->phone) }}" placeholder="Số điện thoại" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        </div>
                        <input type="password" name="password" placeholder="Mật khẩu mới (không bắt buộc)" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        <input type="password" name="password_confirmation" placeholder="Xác nhận mật khẩu mới" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        @error('name')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        @error('email')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        @error('phone')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        @error('password')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Cụm sân phụ trách</p>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach($venues as $venue)
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700 hover:border-blue-300 hover:bg-blue-50">
                                    <input type="checkbox" name="venue_ids[]" value="{{ $venue->id }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" @checked(in_array($venue->id, $assignedVenueIds))>
                                    <span class="truncate">{{ $venue->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('venue_ids')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-700">
                        <span class="material-symbols-outlined text-base">save</span>
                        Lưu phân quyền
                    </button>
                </form>
            @empty
                <div class="p-10 text-center text-sm text-slate-500">Chưa có admin khu vực nào.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
