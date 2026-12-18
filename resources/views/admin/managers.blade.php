@extends('layouts.admin')

@section('title', 'Quản lý Admin khu vực - GoSport')
@section('page_title', 'Quản lý Admin khu vực')

@section('content')
<div class="space-y-6">
    @php($venueOptions = $venues->map(fn ($venue) => ['id' => (string) $venue->id, 'name' => $venue->name])->values())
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
                <div x-data="venueSelector(@js(array_map('strval', (array) old('venue_ids', []))), @js($venueOptions))" class="relative">
                    <button type="button" @click="open = !open" class="flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left text-sm text-slate-700 transition hover:border-blue-400 focus:border-blue-600 focus:bg-white focus:outline-none">
                        <span class="truncate" x-text="selectedNames() || 'Nhấn để chọn khu vực quản lý'"></span>
                        <span class="material-symbols-outlined text-base text-slate-400" :class="open ? 'rotate-180' : ''">expand_more</span>
                    </button>
                    <div x-cloak x-show="open" @click.outside="open = false" x-transition class="absolute left-0 right-0 top-full z-30 mt-2 max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                        @foreach($venues as $venue)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-700 hover:bg-blue-50">
                                <input type="checkbox" value="{{ $venue->id }}" x-model="selected" class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>
                                    <span class="block font-semibold">{{ $venue->name }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ $venue->district }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <template x-for="venueId in selected" :key="venueId">
                        <input type="hidden" name="venue_ids[]" :value="venueId">
                    </template>
                </div>
                <p class="mt-1 text-[11px] text-slate-400">Nhấn vào khung để mở danh sách và chọn một hoặc nhiều cụm sân.</p>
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
                <tr class="align-middle">
                    <td class="px-6 py-4 font-bold text-slate-400">{{ $loop->iteration }}</td>
                    <td class="px-6 py-4">
                        <span class="font-semibold text-slate-900">{{ $admin->email }}</span>
                        <span class="mt-1 block text-xs text-emerald-600">Đang hoạt động</span>
                    </td>
                    <td class="px-6 py-4 font-semibold text-slate-700">{{ $admin->name }}</td>
                    <td class="px-6 py-4 text-slate-600">{{ $admin->phone ?: '—' }}</td>
                    <td class="px-6 py-4">
                        <form method="POST" action="{{ route('admin.managers.venues', $admin) }}" x-data="venueSelector(@js(array_map('strval', $assignedVenueIds)), @js($venueOptions))" class="relative flex items-start gap-2">
                            @csrf @method('PUT')
                            <div class="relative min-w-56">
                                <button type="button" @click="open = !open" class="flex w-full items-center justify-between rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-xs text-slate-700 transition hover:border-blue-400 focus:border-blue-600 focus:outline-none">
                                    <span class="max-w-48 truncate" x-text="selectedNames() || 'Chọn khu vực phụ trách'"></span>
                                    <span class="material-symbols-outlined text-sm text-slate-400" :class="open ? 'rotate-180' : ''">expand_more</span>
                                </button>
                                <div x-cloak x-show="open" @click.outside="open = false" x-transition class="absolute left-0 top-full z-40 mt-2 max-h-56 w-72 overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                                    @foreach($venues as $venue)
                                        <label class="flex cursor-pointer items-start gap-2 rounded-lg px-3 py-2 text-xs text-slate-700 hover:bg-blue-50">
                                            <input type="checkbox" value="{{ $venue->id }}" x-model="selected" class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                            <span>
                                                <span class="block font-semibold">{{ $venue->name }}</span>
                                                <span class="block text-[10px] text-slate-400">{{ $venue->district }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <template x-for="venueId in selected" :key="venueId">
                                    <input type="hidden" name="venue_ids[]" :value="venueId">
                                </template>
                            </div>
                            <button class="shrink-0 rounded-lg bg-slate-800 px-3 py-2 text-xs font-bold text-white transition hover:bg-slate-700">Lưu</button>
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

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6">
            <h2 class="font-bold text-lg text-slate-900">Phạm vi tài chính của chủ sân</h2>
            <p class="mt-1 text-xs text-slate-500">Chủ sân chỉ xem báo cáo và yêu cầu rút tiền của cụm được phân công. Quan hệ sở hữu trong venues.owner_id không tự cấp quyền.</p>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($owners as $owner)
                <form method="POST" action="{{ route('admin.managers.owner-venues', $owner) }}" class="grid gap-3 p-5 lg:grid-cols-[220px_1fr_auto] lg:items-center">
                    @csrf @method('PUT')
                    <div><p class="text-sm font-bold text-slate-800">{{ $owner->name }}</p><p class="text-xs text-slate-500">{{ $owner->email }}</p></div>
                    <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach($venues as $venue)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-100 px-3 py-2 text-xs text-slate-700">
                                <input type="checkbox" name="venue_ids[]" value="{{ $venue->id }}" @checked(in_array((int) $venue->id, $ownerAssignments[$owner->id] ?? [], true)) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>{{ $venue->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button class="rounded-lg bg-slate-800 px-4 py-2 text-xs font-bold text-white hover:bg-slate-700">Lưu phạm vi</button>
                </form>
            @empty
                <p class="p-6 text-sm text-slate-500">Chưa có tài khoản chủ sân. Hãy cấp vai trò owner cho tài khoản trước khi phân công cụm.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    function venueSelector(initialValues = [], venueOptions = []) {
        return {
            open: false,
            selected: initialValues.map(value => String(value)),
            venueOptions,
            selectedNames() {
                return this.selected
                    .map(id => this.venueOptions.find(venue => String(venue.id) === String(id))?.name)
                    .filter(Boolean)
                    .join(', ');
            },
        };
    }
</script>
@endpush
