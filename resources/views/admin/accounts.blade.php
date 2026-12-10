@extends('layouts.admin')

@section('title', 'Quản lý tài khoản - GoSport')
@section('page_title', 'Quản lý tài khoản')

@section('content')
<div x-data="{ openUser: null, lockUser: null, unlockUser: null, lockType: 'temporary', lockUntil: @js(now()->addDay()->format('Y-m-d\\TH:i')), lockReason: '', unlockReason: '' }" @keydown.escape.window="lockUser = null; unlockUser = null" class="space-y-6">
    <div>
        <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Superadmin</p>
        <h1 class="mt-1 text-2xl font-black text-slate-900">Quản lý tài khoản</h1>
        <p class="mt-1 text-sm text-slate-500">Theo dõi trạng thái và khóa/mở khóa tài khoản trong hệ thống.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.accounts.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_180px_180px_auto]" novalidate>
            <input type="text" name="search" value="{{ $search }}" placeholder="Tìm theo họ tên, username, email, số điện thoại..." class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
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
            <table class="w-full min-w-[1500px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-4">Họ tên</th>
                        <th class="px-4 py-4">Username</th>
                        <th class="px-4 py-4">Email / SĐT</th>
                        <th class="px-4 py-4">Vai trò chính</th>
                        <th class="px-4 py-4">Trạng thái</th>
                        <th class="px-4 py-4">Cảnh báo</th>
                        <th class="px-4 py-4">Report / Khiếu nại</th>
                        <th class="px-4 py-4">Số dư ví</th>
                        <th class="px-4 py-4">Ngày tạo</th>
                        <th class="px-4 py-4 text-right">Thao tác</th>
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
                            <td class="px-4 py-4">
                                <span class="font-bold text-slate-900">{{ $user->name }}</span>
                                <span class="mt-1 block text-[11px] text-slate-400">Tài khoản chưa có dấu hiệu rủi ro gần đây.</span>
                            </td>
                            <td class="px-4 py-4 font-semibold text-slate-700">{{ \Illuminate\Support\Str::before($user->email, '@') }}</td>
                            <td class="px-4 py-4">
                                <span class="block text-slate-700">{{ $user->email }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $user->phone ?: '—' }}</span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700">{{ $roleLabels[$user->role] ?? $user->role }}</span>
                            </td>
                            <td class="px-4 py-4">
                                @if($user->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Đang hoạt động
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                        Đã khóa
                                    </span>
                                    <span class="mt-1 block text-[11px] text-slate-500">
                                        {{ $user->locked_until ? 'Đến ' . $user->locked_until->format('d/m/Y H:i') : 'Vĩnh viễn' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $user->is_active ? 'Bình thường' : 'Cần xử lý' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs font-semibold text-slate-600">0 / 0</td>
                            <td class="px-4 py-4 text-xs font-semibold text-slate-700">{{ number_format((float) ($user->wallet?->balance ?? 0), 0, ',', '.') }} đ</td>
                            <td class="px-4 py-4 text-xs text-slate-600">{{ $user->created_at?->format('d/m/Y') }}</td>
                            <td class="px-4 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" @click="openUser = openUser === {{ $user->id }} ? null : {{ $user->id }}" title="Xem thông tin tài khoản" aria-label="Xem thông tin tài khoản" class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700 transition hover:bg-blue-100">
                                        <span class="material-symbols-outlined text-lg">visibility</span>
                                    </button>
                                @if($user->isSuperAdmin())
                                    <span title="Tài khoản superadmin được bảo vệ" aria-label="Tài khoản superadmin được bảo vệ" class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                                        <span class="material-symbols-outlined text-lg">lock</span>
                                    </span>
                                @elseif($user->is_active)
                                    <button type="button" @click="lockUser = { id: {{ $user->id }}, name: @js($user->name), action: @js(route('admin.accounts.toggle', $user)) }; lockType = 'temporary'; lockUntil = @js(now()->addDay()->format('Y-m-d\\TH:i')); lockReason = ''" title="Khóa tài khoản" aria-label="Khóa tài khoản" class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-700 transition hover:bg-rose-100">
                                        <span class="material-symbols-outlined text-lg">lock</span>
                                    </button>
                                @else
                                    <button type="button" @click="unlockUser = { id: {{ $user->id }}, name: @js($user->name), action: @js(route('admin.accounts.toggle', $user)) }; unlockReason = ''" title="Mở khóa tài khoản" aria-label="Mở khóa tài khoản" class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 transition hover:bg-emerald-100">
                                        <span class="material-symbols-outlined text-lg">lock_open</span>
                                    </button>
                                @endif
                                </div>
                            </td>
                        </tr>
                        <tr x-show="openUser === {{ $user->id }}" x-cloak class="bg-blue-50/40">
                            <td colspan="10" class="px-6 py-5">
                                <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                    <div><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Họ tên</p><p class="mt-1 font-semibold text-slate-900">{{ $user->name }}</p></div>
                                    <div><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Email</p><p class="mt-1 font-semibold text-slate-900">{{ $user->email }}</p></div>
                                    <div><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Số điện thoại</p><p class="mt-1 font-semibold text-slate-900">{{ $user->phone ?: 'Chưa cập nhật' }}</p></div>
                                    <div><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Mật khẩu</p><p class="mt-1 text-xs text-slate-600">Không thể hiển thị vì đã được mã hóa.</p></div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="p-10 text-center text-sm text-slate-500">Không tìm thấy tài khoản phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $users->links() }}</div>
    </div>
    <div x-cloak x-show="lockUser !== null" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4" @click.self="lockUser = null">
        <div x-show="lockUser !== null" x-transition class="w-full max-w-xl rounded-xl border border-slate-200 bg-white p-4 text-slate-900 shadow-2xl" @click.stop>
            <form method="POST" x-bind:action="lockUser ? lockUser.action : ''" class="space-y-4">
                @csrf
                <div>
                    <h2 class="text-sm font-bold">Khóa tài khoản</h2>
                    <p class="mt-3 text-xs font-semibold text-slate-600">Go Sport - <span x-text="lockUser?.name"></span></p>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold text-slate-700">Thời gian khóa</p>
                    <div class="flex gap-2">
                        <label class="cursor-pointer rounded-lg border px-3 py-2 text-xs font-semibold transition" :class="lockType === 'temporary' ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-slate-200 text-slate-600 hover:border-slate-400'">
                            <input type="radio" name="lock_type" value="temporary" x-model="lockType" class="sr-only">
                            Tạm thời
                        </label>
                        <label class="cursor-pointer rounded-lg border px-3 py-2 text-xs font-semibold transition" :class="lockType === 'permanent' ? 'border-rose-600 bg-rose-50 text-rose-700' : 'border-slate-200 text-slate-600 hover:border-slate-400'">
                            <input type="radio" name="lock_type" value="permanent" x-model="lockType" class="sr-only">
                            Vĩnh viễn
                        </label>
                    </div>
                </div>

                <div x-show="lockType === 'temporary'" x-transition>
                    <label for="locked_until" class="mb-1.5 block text-xs font-semibold text-slate-700">Khóa đến</label>
                    <input id="locked_until" type="datetime-local" name="locked_until" x-model="lockUntil" :required="lockType === 'temporary'" min="{{ now()->format('Y-m-d\\TH:i') }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 focus:border-emerald-600 focus:outline-none">
                </div>

                <div>
                    <label for="lock_reason" class="mb-1.5 block text-xs font-semibold text-slate-700">Lý do khóa</label>
                    <textarea id="lock_reason" name="lock_reason" x-model="lockReason" required rows="4" placeholder="Nhập lý do để lưu audit log" class="w-full resize-y rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="lockUser = null" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">Hủy</button>
                    <button type="submit" class="rounded-lg bg-rose-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-600">Xác nhận khóa</button>
                </div>
            </form>
        </div>
    </div>

    <div x-cloak x-show="unlockUser !== null" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4" @click.self="unlockUser = null">
        <div x-show="unlockUser !== null" x-transition class="w-full max-w-xl rounded-xl border border-slate-200 bg-white p-4 text-slate-900 shadow-2xl" @click.stop>
            <form method="POST" x-bind:action="unlockUser ? unlockUser.action : ''" class="space-y-4">
                @csrf
                <div>
                    <h2 class="text-sm font-bold">Mở khóa tài khoản</h2>
                    <p class="mt-3 text-xs font-semibold text-slate-600">Go Sport - <span x-text="unlockUser?.name"></span></p>
                </div>

                <div>
                    <label for="unlock_reason" class="mb-1.5 block text-xs font-semibold text-slate-700">Lý do mở khóa</label>
                    <textarea id="unlock_reason" name="unlock_reason" x-model="unlockReason" required rows="4" placeholder="Nhập lý do để lưu audit log" class="w-full resize-y rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="unlockUser = null" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">Hủy</button>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">Xác nhận mở khóa</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
