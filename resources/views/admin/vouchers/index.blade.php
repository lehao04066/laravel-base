@extends('layouts.admin')

@section('title', 'Kho Voucher - GoSport')
@section('page_title', 'Kho Voucher')

@push('styles')
    <style>[x-cloak] { display: none !important; }</style>
@endpush

@section('content')
@php
    $voucherBaseUrl = url('/admin/vouchers');
    $defaultStartDate = now()->format('Y-m-d');
@endphp

<div
    class="space-y-5"
    x-data="voucherManager()"
    @if($editVoucher)
        x-init="openEdit({
            id: {{ $editVoucher->id }},
            code: @js($editVoucher->code),
            venue_id: @js((string) ($editVoucher->venue_id ?? '')),
            title: @js($editVoucher->title),
            discount_type: @js($editVoucher->discount_type),
            discount_value: @js((string) $editVoucher->discount_value),
            max_discount_amount: @js((string) ($editVoucher->max_discount_amount ?? '')),
            min_order_amount: @js((string) $editVoucher->min_order_amount),
            usage_limit: @js((string) $editVoucher->usage_limit),
            start_date: @js($editVoucher->start_date?->format('Y-m-d')),
            end_date: @js($editVoucher->end_date?->format('Y-m-d')),
            is_active: @js($editVoucher->is_active ? '1' : '0')
        })"
    @endif
>
    <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Promotion / System</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Kho Voucher</h1>
            <p class="mt-1 text-sm text-slate-500">Quản lý mã giảm giá áp dụng cho các lượt đặt sân.</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700">
            <span class="material-symbols-outlined text-lg">add</span>
            Thêm voucher
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
            Vui lòng kiểm tra lại các trường được báo đỏ trong biểu mẫu voucher.
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.vouchers.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_180px_auto]" novalidate>
            <div class="relative">
                <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-slate-400">search</span>
                <input type="text" name="search" value="{{ $search }}" placeholder="Tìm theo mã hoặc tên voucher..." class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
            </div>
            <select name="status" class="h-10 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                <option value="all" @selected($status === 'all')>Tất cả trạng thái</option>
                <option value="active" @selected($status === 'active')>Đang bật</option>
                <option value="inactive" @selected($status === 'inactive')>Đã tắt</option>
            </select>
            <button class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-bold text-white transition hover:bg-slate-700">
                <span class="material-symbols-outlined text-base">filter_alt</span>
                Lọc
            </button>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1200px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-4">Mã</th>
                        <th class="px-4 py-4">Tên</th>
                        <th class="px-4 py-4">Loại giảm</th>
                        <th class="px-4 py-4">Giá trị</th>
                        <th class="px-4 py-4">Đơn tối thiểu</th>
                        <th class="px-4 py-4">Số lượng</th>
                        <th class="px-4 py-4">Đã dùng</th>
                        <th class="px-4 py-4">Hiệu lực</th>
                        <th class="px-4 py-4">Trạng thái</th>
                        <th class="px-4 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($vouchers as $voucher)
                        @php
                            $isExpired = $voucher->end_date?->isBefore(today());
                            $isNotStarted = $voucher->start_date?->isAfter(today());
                            $isExhausted = $voucher->used_count >= $voucher->usage_limit;
                            $isApplied = $voucher->is_active && ! $isExpired && ! $isNotStarted && ! $isExhausted;
                            $statusLabel = ! $voucher->is_active ? 'Tạm ngừng' : ($isExpired ? 'Hết hạn' : ($isNotStarted ? 'Chưa bắt đầu' : ($isExhausted ? 'Hết lượt' : 'Đang áp dụng')));
                            $statusClass = $isApplied ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600';
                        @endphp
                        <tr class="align-middle hover:bg-slate-50/70">
                            <td class="px-4 py-4"><span class="font-mono font-bold text-slate-900">{{ $voucher->code }}</span></td>
                            <td class="px-4 py-4"><span class="font-semibold text-slate-800">{{ $voucher->title }}</span><span class="block text-[11px] text-slate-400">{{ $voucher->venue?->name ?? 'Toàn hệ thống' }}</span></td>
                            <td class="px-4 py-4 text-slate-600">{{ $voucher->discount_type === 'percent' ? 'Phần trăm' : 'Tiền mặt' }}</td>
                            <td class="px-4 py-4 font-bold text-slate-900">
                                {{ number_format((float) $voucher->discount_value, 0, ',', '.') }}{{ $voucher->discount_type === 'percent' ? '%' : ' đ' }}
                            </td>
                            <td class="px-4 py-4 text-slate-700">{{ number_format((float) $voucher->min_order_amount, 0, ',', '.') }} đ</td>
                            <td class="px-4 py-4 text-slate-700">{{ number_format($voucher->usage_limit, 0, ',', '.') }}</td>
                            <td class="px-4 py-4 text-slate-700">{{ number_format($voucher->used_count, 0, ',', '.') }}</td>
                            <td class="px-4 py-4 text-xs text-slate-600">
                                {{ $voucher->start_date?->format('d/m/Y') }} - {{ $voucher->end_date?->format('d/m/Y') }}
                            </td>
                            <td class="px-4 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $statusClass }}">{{ $statusLabel }}</span></td>
                            <td class="px-4 py-4">
                                <div class="flex justify-end gap-2">
                                    <button
                                        type="button"
                                        title="Sửa voucher"
                                        @click="openEdit({
                                            id: {{ $voucher->id }},
                                            code: @js($voucher->code),
                                            venue_id: @js((string) ($voucher->venue_id ?? '')),
                                            title: @js($voucher->title),
                                            discount_type: @js($voucher->discount_type),
                                            discount_value: @js((string) $voucher->discount_value),
                                            max_discount_amount: @js((string) ($voucher->max_discount_amount ?? '')),
                                            min_order_amount: @js((string) $voucher->min_order_amount),
                                            usage_limit: @js((string) $voucher->usage_limit),
                                            start_date: @js($voucher->start_date?->format('Y-m-d')),
                                            end_date: @js($voucher->end_date?->format('Y-m-d')),
                                            is_active: @js($voucher->is_active ? '1' : '0')
                                        })"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700"
                                    >
                                        <span class="material-symbols-outlined text-base">edit</span>
                                    </button>
                                    <button
                                        type="button"
                                        title="{{ $voucher->is_active ? 'Tắt voucher' : 'Bật voucher' }}"
                                        @click="openToggle({ id: {{ $voucher->id }}, code: @js($voucher->code), active: {{ $voucher->is_active ? 'true' : 'false' }} })"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-rose-200 bg-white text-rose-600 shadow-sm transition hover:bg-rose-50"
                                    >
                                        <span class="material-symbols-outlined text-base">power_settings_new</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="p-12 text-center text-sm text-slate-500">Chưa có voucher phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $vouchers->links() }}</div>
    </div>

    <div x-cloak x-show="showForm" x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 p-4" @keydown.escape.window="showForm = false">
        <div class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl" @click.outside="showForm = false">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-black text-slate-900" x-text="formMode === 'edit' ? 'Sửa voucher hệ thống' : 'Thêm voucher hệ thống'"></h2>
                    <p class="mt-1 text-xs text-slate-500">Thông tin hiển thị trong kho voucher và khi khách đặt sân.</p>
                </div>
                <button type="button" @click="showForm = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><span class="material-symbols-outlined">close</span></button>
            </div>

            <form method="POST" :action="formAction" class="mt-5 space-y-4" novalidate>
                @csrf
                <template x-if="formMode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="block text-xs font-bold text-slate-700 md:col-span-2">Áp dụng tại
                        <select name="venue_id" x-model="form.venue_id" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm">
                            @if($isSuperAdmin)<option value="">Toàn hệ thống</option>@endif
                            @foreach($venues as $venue)
                                <option value="{{ $venue->id }}">{{ $venue->name }}</option>
                            @endforeach
                        </select>
                        @error('venue_id')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Mã voucher
                        <input type="text" name="code" x-model="form.code" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-mono uppercase focus:border-blue-600 focus:bg-white focus:outline-none">
                        @error('code')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Tên voucher
                        <input type="text" name="title" x-model="form.title" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        @error('title')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Loại giảm
                        <select name="discount_type" x-model="form.discount_type" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                            <option value="percent">Phần trăm</option>
                            <option value="fixed">Tiền mặt</option>
                        </select>
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Giá trị giảm
                        <input type="number" name="discount_value" min="0.01" step="0.01" x-model="form.discount_value" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        @error('discount_value')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Giảm tối đa (đ)
                        <input type="number" name="max_discount_amount" min="0" step="1000" x-model="form.max_discount_amount" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Đơn tối thiểu (đ)
                        <input type="number" name="min_order_amount" min="0" step="1000" x-model="form.min_order_amount" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Tổng số lượng
                        <input type="number" name="usage_limit" min="1" step="1" x-model="form.usage_limit" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        @error('usage_limit')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Trạng thái
                        <select name="is_active" x-model="form.is_active" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                            <option value="1">Đang áp dụng</option>
                            <option value="0">Tạm ngừng</option>
                        </select>
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Bắt đầu
                        <input type="date" name="start_date" x-model="form.start_date" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        @error('start_date')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Kết thúc
                        <input type="date" name="end_date" x-model="form.end_date" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                        @error('end_date')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" @click="showForm = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-50">Hủy</button>
                    <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white hover:bg-blue-700" x-text="formMode === 'edit' ? 'Lưu thay đổi' : 'Thêm voucher'"></button>
                </div>
            </form>
        </div>
    </div>

    <div x-cloak x-show="showToggle" x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/40 p-4">
        <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl" @click.outside="showToggle = false">
            <h2 class="text-base font-black text-slate-900" x-text="toggle.active ? 'Tắt voucher hệ thống?' : 'Bật voucher hệ thống?'" ></h2>
            <p class="mt-3 text-sm text-slate-600">Voucher <span class="font-mono font-bold text-slate-900" x-text="toggle.code"></span> <span x-text="toggle.active ? 'sẽ ngừng áp dụng cho các lượt sử dụng mới.' : 'sẽ được áp dụng lại cho khách hàng.'"></span></p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="showToggle = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-50">Hủy</button>
                <form method="POST" :action="toggleAction">
                    @csrf
                    <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-bold text-white hover:bg-rose-700" x-text="toggle.active ? 'Tắt voucher' : 'Bật voucher'"></button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        function voucherManager() {
            const defaultForm = () => ({
                id: null,
                code: '',
                venue_id: @js($isSuperAdmin ? '' : (string) ($venues->first()?->id ?? '')),
                title: '',
                discount_type: 'percent',
                discount_value: '',
                max_discount_amount: '',
                min_order_amount: '0',
                usage_limit: '100',
                start_date: @js($defaultStartDate),
                end_date: '',
                is_active: '1',
            });

            return {
                showForm: false,
                showToggle: false,
                formMode: 'create',
                formAction: @js(route('admin.vouchers.store')),
                toggleAction: '',
                form: defaultForm(),
                toggle: { id: null, code: '', active: false },
                openCreate() {
                    this.formMode = 'create';
                    this.formAction = @js(route('admin.vouchers.store'));
                    this.form = defaultForm();
                    this.showForm = true;
                },
                openEdit(voucher) {
                    this.formMode = 'edit';
                    this.formAction = @js($voucherBaseUrl) + '/' + voucher.id;
                    this.form = Object.assign(defaultForm(), voucher);
                    this.showForm = true;
                },
                openToggle(voucher) {
                    this.toggle = voucher;
                    this.toggleAction = @js($voucherBaseUrl) + '/' + voucher.id + '/toggle';
                    this.showToggle = true;
                },
            };
        }
    </script>
@endpush
@endsection
