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
                <p class="text-xs text-slate-500">Tạo tài khoản và gán admin quản lý khu vực ngay sau khi lưu.</p>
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
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Khu vực quản lý</label>
                <select name="venue_ids[]" multiple size="5" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                    @foreach($venues as $venue)
                        <option value="{{ $venue->id }}" @selected(in_array((string) $venue->id, (array) old('venue_ids', []), true))>{{ $venue->name }} — {{ $venue->district }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-[11px] text-slate-400">Giữ Ctrl / Cmd để chọn nhiều cụm sân.</p>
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
            <h2 class="font-bold text-lg text-slate-900">Thông tin tài khoản admin khu vực</h2>
            <p class="mt-1 text-xs text-slate-500">Admin mới sẽ được gán khu vực ngay khi tạo tài khoản.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4">#</th>
                        <th class="px-6 py-4">Tài khoản</th>
                        <th class="px-6 py-4">Họ tên</th>
                        <th class="px-6 py-4">Số điện thoại</th>
                        <th class="px-6 py-4">Khu vực phụ trách</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
            @forelse($admins as $admin)
                @php($assignedVenueIds = $assignments[$admin->id] ?? [])
                @php($assignedVenues = $venues->whereIn('id', $assignedVenueIds))
                <tr class="align-middle">
                    <td class="px-6 py-4 font-bold text-slate-400">{{ $loop->iteration }}</td>
                    <td class="px-6 py-4">
                        <span class="font-semibold text-slate-900">{{ $admin->email }}</span>
                        <span class="mt-1 block text-xs text-emerald-600">Đang hoạt động</span>
                    </td>
                    <td class="px-6 py-4 font-semibold text-slate-700">{{ $admin->name }}</td>
                    <td class="px-6 py-4 text-slate-600">{{ $admin->phone ?: '—' }}</td>
                    <td class="px-6 py-4">
                        @forelse($assignedVenues as $venue)
                            <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">{{ $venue->name }}</span>
                        @empty
                            <span class="text-xs text-amber-600">Chưa được gán khu vực</span>
                        @endforelse
                        <form method="POST" action="{{ route('admin.managers.venues', $admin) }}" class="mt-2 flex items-start gap-2">
                            @csrf @method('PUT')
                            <select name="venue_ids[]" multiple size="3" class="rounded-lg border-slate-200 text-xs">
                                @foreach($venues as $venue)
                                    <option value="{{ $venue->id }}" @selected(in_array($venue->id, $assignedVenueIds, true))>{{ $venue->name }}</option>
                                @endforeach
                            </select>
                            <button class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-bold text-white">Lưu phân quyền</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-10 text-center text-sm text-slate-500">Chưa có admin khu vực nào.</td></tr>
            @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
