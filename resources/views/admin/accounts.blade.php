@extends('layouts.admin')

@section('title', 'Quản lý tài khoản - GoSport')
@section('page_title', 'Quản lý tài khoản')

@section('content')
<div class="space-y-6">
    <div>
        <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Superadmin</p>
        <h1 class="mt-1 text-2xl font-black text-slate-900">Quản lý tài khoản</h1>
        <p class="mt-1 text-sm text-slate-500">Theo dõi trạng thái và khóa/mở khóa tài khoản trong hệ thống.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.accounts.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_180px_180px_auto]" novalidate>
            <input type="text" name="search" value="{{ $search }}" placeholder="Tìm tên, email hoặc số điện thoại" class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
            <select name="role" class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                <option value="all" @selected($role === 'all')>Tất cả vai trò</option>
                <option value="super_admin" @selected($role === 'super_admin')>Superadmin</option>
                <option value="admin" @selected($role === 'admin')>Admin khu vực</option>
                <option value="owner" @selected($role === 'owner')>Chủ sân</option>
                <option value="staff" @selected($role === 'staff')>Nhân viên</option>
                <option value="customer" @selected($role === 'customer')>Khách hàng</option>
                <option value="client" @selected($role === 'client')>Client</option>
            </select>
            <select name="status" class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                <option value="all" @selected($status === 'all')>Tất cả trạng thái</option>
                <option value="active" @selected($status === 'active')>Đang hoạt động</option>
                <option value="locked" @selected($status === 'locked')>Đã khóa</option>
            </select>
            <button class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white transition hover:bg-blue-700">
                <span class="material-symbols-outlined text-base">search</span>
                Lọc
            </button>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4">Tài khoản</th>
                        <th class="px-6 py-4">Liên hệ</th>
                        <th class="px-6 py-4">Vai trò</th>
                        <th class="px-6 py-4">Trạng thái</th>
                        <th class="px-6 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        @php
                            $roleLabels = [
                                'super_admin' => 'Superadmin',
                                'admin' => 'Admin khu vực',
                                'owner' => 'Chủ sân',
                                'staff' => 'Nhân viên',
                                'coach' => 'Huấn luyện viên',
                                'customer' => 'Khách hàng',
                                'client' => 'Client',
                            ];
                        @endphp
                        <tr class="align-middle {{ !$user->is_active ? 'bg-rose-50/40' : '' }}">
                            <td class="px-6 py-4">
                                <span class="font-bold text-slate-900">{{ $user->name }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $user->email }}</span>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $user->phone ?: '—' }}</td>
                            <td class="px-6 py-4">
                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700">{{ $roleLabels[$user->role] ?? $user->role }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    {{ $user->is_active ? 'Đang hoạt động' : 'Đã khóa' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($user->isSuperAdmin())
                                    <span class="text-xs font-semibold text-slate-400">Tài khoản bảo vệ</span>
                                @else
                                    <form method="POST" action="{{ route('admin.accounts.toggle', $user) }}" class="inline" onsubmit="return confirm('{{ $user->is_active ? 'Khóa' : 'Mở khóa' }} tài khoản này?')">
                                        @csrf
                                        <button class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {{ $user->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            <span class="material-symbols-outlined text-base">{{ $user->is_active ? 'lock' : 'lock_open' }}</span>
                                            {{ $user->is_active ? 'Khóa tài khoản' : 'Mở khóa' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-10 text-center text-sm text-slate-500">Không tìm thấy tài khoản phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $users->links() }}</div>
    </div>
</div>
@endsection
