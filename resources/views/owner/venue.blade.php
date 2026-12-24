@extends('layouts.owner')

@section('title', $venue->name.' - GoSport Owner')

@section('content')
<div class="space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><a href="{{ route('owner.dashboard') }}" class="text-xs font-bold text-amber-400 hover:text-amber-300">← Về bảng điều hành</a><h1 class="mt-3 font-headline text-3xl font-bold text-white">{{ $venue->name }}</h1><p class="mt-2 text-sm text-slate-400">{{ $venue->address ?: 'Chưa cập nhật địa chỉ' }}</p></div><span class="rounded-full px-3 py-1.5 text-xs font-bold {{ $venue->is_active ? 'bg-emerald-400/10 text-emerald-300' : 'bg-slate-800 text-slate-400' }}">{{ $venue->is_active ? 'Đang hoạt động' : 'Tạm ngưng' }}</span></div>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-5"><div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs text-slate-400">Sân hoạt động</p><b class="mt-2 block text-2xl text-emerald-400">{{ $stats['active_courts'] }}</b></div><div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs text-slate-400">Tổng đơn</p><b class="mt-2 block text-2xl text-blue-400">{{ $stats['bookings'] }}</b></div><div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs text-slate-400">Đơn hôm nay</p><b class="mt-2 block text-2xl text-violet-400">{{ $stats['today'] }}</b></div><div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs text-slate-400">Doanh thu hôm nay</p><b class="mt-2 block text-xl text-amber-300">{{ number_format($stats['today_revenue'], 0, ',', '.') }}đ</b></div><div class="col-span-2 rounded-2xl border border-amber-400/30 bg-amber-400/10 p-5 md:col-span-1"><p class="text-xs text-amber-300">Doanh thu tích lũy</p><b class="mt-2 block text-xl text-amber-300">{{ number_format($stats['revenue'], 0, ',', '.') }}đ</b></div></div>

    @php
        $policyRows = old('policies');
        if ($policyRows === null) {
            $policyRows = $venue->cancellationPolicies->map(fn ($policy) => [
                'min_hours_before_start' => $policy->min_hours_before_start,
                'refund_percentage' => (float) $policy->refund_percentage,
            ])->values()->all();
        }
        if (empty($policyRows)) {
            $policyRows = [
                ['min_hours_before_start' => '', 'refund_percentage' => ''],
                ['min_hours_before_start' => '', 'refund_percentage' => ''],
            ];
        }
    @endphp
    <section id="cancellation-policies" class="scroll-mt-6 rounded-2xl border border-amber-400/30 bg-slate-900 p-6" x-data="{ policies: @js($policyRows) }">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-amber-400">Tự động áp dụng khi khách hủy</p>
                <h2 class="mt-1 font-headline text-xl font-bold text-white">Chính sách hủy &amp; hoàn tiền</h2>
                <p class="mt-1 max-w-2xl text-xs leading-5 text-slate-400">Nhập nhiều mốc. Hệ thống chọn mốc cao nhất mà khách đạt được rồi tự cộng khoản hoàn vào Ví GoSport của khách, không cần Admin duyệt.</p>
            </div>
            <span class="rounded-full bg-emerald-400/10 px-3 py-1.5 text-[11px] font-bold text-emerald-300">Tự động hoàn</span>
        </div>
        @php($policyErrors = collect($errors->getMessages())->filter(fn ($messages, $key) => $key === 'policies' || str_starts_with($key, 'policies.'))->flatten())
        @if($policyErrors->isNotEmpty())
            <div class="mt-4 space-y-1 rounded-xl border border-rose-400/30 bg-rose-400/10 px-4 py-3 text-xs font-semibold text-rose-300" role="alert">
                @foreach($policyErrors as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('owner.venues.cancellation-policies.update', $venue->id) }}" class="mt-5" novalidate>
            @csrf
            <div class="overflow-x-auto rounded-xl border border-slate-800">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-slate-950/70 text-[11px] uppercase tracking-wider text-slate-500">
                        <tr><th class="px-4 py-3">Hủy trước giờ chơi ít nhất</th><th class="px-4 py-3">Tỷ lệ hoàn</th><th class="px-4 py-3 text-right">Thao tác</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <template x-for="(policy, index) in policies" :key="index">
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <input type="number" min="0" max="8760" x-model="policy.min_hours_before_start" :name="`policies[${index}][min_hours_before_start]`" class="h-10 w-36 rounded-lg border border-slate-700 bg-slate-950 px-3 text-sm text-white focus:border-amber-400 focus:outline-none" placeholder="2">
                                        <span class="text-xs text-slate-500">giờ</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <input type="number" min="0" max="100" step="0.01" x-model="policy.refund_percentage" :name="`policies[${index}][refund_percentage]`" class="h-10 w-36 rounded-lg border border-slate-700 bg-slate-950 px-3 text-sm text-white focus:border-amber-400 focus:outline-none" placeholder="100">
                                        <span class="text-xs text-slate-500">%</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right"><button type="button" @click="policies.splice(index, 1)" class="rounded-lg border border-slate-700 px-3 py-2 text-xs font-bold text-slate-400 hover:border-rose-400/50 hover:text-rose-300">Xóa</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <button type="button" @click="if (policies.length < 20) policies.push({ min_hours_before_start: '', refund_percentage: '' })" :disabled="policies.length >= 20" class="rounded-xl border border-amber-400/40 px-4 py-2.5 text-xs font-bold text-amber-300 hover:bg-amber-400/10 disabled:cursor-not-allowed disabled:opacity-50">+ Thêm mốc hoàn tiền</button>
                <button type="submit" class="rounded-xl bg-amber-400 px-5 py-2.5 text-xs font-bold text-slate-950 hover:bg-amber-300">Lưu chính sách</button>
            </div>
            <p class="mt-3 text-[11px] leading-5 text-slate-500">Ví dụ: 2 giờ → 100%; 1 giờ → 50%. Hủy sớm hơn 2 giờ hoàn 100%; từ 1 đến dưới 2 giờ hoàn 50%; dưới 1 giờ hoàn 0%. Tiền hoàn vào Ví GoSport của khách.</p>
        </form>
    </section>

    <div class="grid gap-6 lg:grid-cols-2"><section class="rounded-2xl border border-slate-800 bg-slate-900 p-6"><div class="flex items-center justify-between"><div><h2 class="font-headline text-xl font-bold text-white">Doanh thu 7 ngày</h2><p class="mt-1 text-xs text-slate-400">Các giao dịch đã thanh toán.</p></div><span class="text-xs font-bold text-amber-300">VNĐ</span></div><div class="mt-6 flex h-48 items-end gap-2 border-b border-slate-800">@foreach($chartData as $point)<div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-2"><span class="text-[9px] text-slate-500">{{ number_format($point['revenue'] / 1000, 0) }}k</span><div class="w-full rounded-t-lg bg-amber-400/80" style="height: {{ max(8, min(100, $point['revenue'] > 0 ? ($point['revenue'] / max(1, collect($chartData)->max('revenue'))) * 100 : 0)) }}%" title="{{ number_format($point['revenue'], 0, ',', '.') }}đ"></div><span class="text-[10px] text-slate-500">{{ $point['label'] }}</span></div>@endforeach</div></section><section class="rounded-2xl border border-slate-800 bg-slate-900 p-6"><div class="flex items-center justify-between"><div><h2 class="font-headline text-xl font-bold text-white">Công suất giờ cao điểm</h2><p class="mt-1 text-xs text-slate-400">Khung 18:00 - 21:00 trong 7 ngày.</p></div><span class="text-xs font-bold text-violet-300">%</span></div><div class="mt-6 flex h-48 items-end gap-2 border-b border-slate-800">@foreach($chartData as $point)<div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-2"><span class="text-[9px] text-slate-500">{{ $point['occupancy'] }}%</span><div class="w-full rounded-t-lg bg-violet-400/80" style="height: {{ max(8, $point['occupancy']) }}%" title="{{ $point['occupancy'] }}%"></div><span class="text-[10px] text-slate-500">{{ $point['label'] }}</span></div>@endforeach</div></section></div>

    <div class="grid gap-6 lg:grid-cols-2"><section class="rounded-2xl border border-slate-800 bg-slate-900 p-6"><h2 class="font-headline text-xl font-bold text-white">Danh sách sân</h2><div class="mt-5 grid gap-3 sm:grid-cols-2">@forelse($venue->courts as $court)<div class="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 p-4"><div><b class="block text-sm text-white">{{ $court->name ?: 'Sân '.$court->court_number }}</b><span class="text-xs text-slate-500">{{ $court->surface_type ?: 'Chưa cập nhật mặt sân' }}</span></div><span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $court->is_active ? 'bg-emerald-400/10 text-emerald-300' : 'bg-slate-800 text-slate-500' }}">{{ $court->is_active ? 'Hoạt động' : 'Tắt' }}</span></div>@empty<div class="text-sm text-slate-500">Chưa có sân.</div>@endforelse</div></section><section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900"><div class="border-b border-slate-800 p-6"><h2 class="font-headline text-xl font-bold text-white">Đơn gần đây</h2></div><div class="overflow-x-auto"><table class="w-full text-left text-xs"><thead class="bg-slate-950/50 uppercase text-slate-500"><tr><th class="px-5 py-3">Mã đơn</th><th class="px-5 py-3">Khách</th><th class="px-5 py-3">Ngày</th><th class="px-5 py-3 text-right">Trạng thái</th></tr></thead><tbody class="divide-y divide-slate-800">@forelse($recentBookings as $booking)<tr><td class="px-5 py-4 font-mono font-bold text-blue-400">{{ $booking->booking_code }}</td><td class="px-5 py-4 text-slate-300">{{ $booking->customer_name ?? $booking->user?->name ?? 'Khách hàng' }}</td><td class="px-5 py-4 text-slate-400">{{ $booking->booking_date?->format('d/m/Y') }}</td><td class="px-5 py-4 text-right text-slate-400">{{ strtoupper(str_replace('_', ' ', $booking->status)) }}</td></tr>@empty<tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">Chưa có đơn.</td></tr>@endforelse</tbody></table></div></section></div>
</div>
@endsection
