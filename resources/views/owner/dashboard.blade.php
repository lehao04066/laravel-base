@extends('layouts.owner')

@section('title', 'Trang chủ chủ sân - GoSport')

@section('content')
@php($maxRevenue = max(1, collect($chartData)->max(fn ($point) => max(0, $point['revenue']))))
<div class="space-y-8">
    <header>
        <p class="text-xs font-bold uppercase tracking-[.2em] text-amber-400">OWNER CENTER</p>
        <h1 class="mt-2 font-headline text-3xl font-bold text-white">Tài chính & vận hành sân</h1>
        <p class="mt-2 text-sm text-slate-400">Doanh thu lấy theo giao dịch thu thành công, trừ các khoản hoàn đã xử lý.</p>
    </header>

    <form method="GET" action="{{ route('owner.dashboard') }}" class="flex flex-col gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4 sm:flex-row sm:items-end">
        <label class="flex-1 text-xs font-semibold text-slate-400">Cụm sân
            <select name="venue_id" class="mt-1 block h-11 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 text-sm text-white">
                <option value="">Tất cả cụm sân</option>
                @foreach($venues as $venue)
                    <option value="{{ $venue->id }}" @selected($selectedVenueId === $venue->id)>{{ $venue->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex-1 text-xs font-semibold text-slate-400">Từ ngày
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block h-11 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 text-sm text-white">
        </label>
        <label class="flex-1 text-xs font-semibold text-slate-400">Đến ngày
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block h-11 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 text-sm text-white">
        </label>
        <button class="h-11 rounded-xl bg-amber-400 px-5 text-sm font-bold text-slate-950 hover:bg-amber-300">Lọc số liệu</button>
        @if($errors->any())<p class="text-xs text-rose-300">{{ $errors->first() }}</p>@endif
    </form>

    <section class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-2xl border border-amber-400/30 bg-amber-400/10 p-5"><p class="text-xs font-bold text-amber-300">Thực thu kỳ lọc</p><b class="mt-3 block text-xl text-amber-200">{{ number_format($stats['period_revenue'], 0, ',', '.') }}đ</b><span class="mt-1 block text-[10px] text-slate-400">Thu {{ number_format($stats['period_collected'], 0, ',', '.') }}đ · Hoàn {{ number_format($stats['period_refunded'], 0, ',', '.') }}đ</span></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Thực thu hôm nay</p><b class="mt-3 block text-xl text-emerald-300">{{ number_format($stats['today_revenue'], 0, ',', '.') }}đ</b></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Thực thu tháng này</p><b class="mt-3 block text-xl text-emerald-300">{{ number_format($stats['month_revenue'], 0, ',', '.') }}đ</b></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Lượt đặt hôm nay</p><b class="mt-3 block text-3xl text-blue-300">{{ $stats['today'] }}</b></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Lấp đầy giờ cao điểm</p><b class="mt-3 block text-3xl text-violet-300">{{ number_format($stats['peak_occupancy'], 1) }}%</b><span class="mt-1 block text-[10px] text-slate-500">{{ $stats['peak_window'] }} · theo thời lượng đã đặt</span></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Cụm sân / sân hoạt động</p><b class="mt-3 block text-3xl text-white">{{ $stats['venues'] }} / {{ $stats['courts'] }}</b></div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
            <div class="flex items-center justify-between"><div><h2 class="font-headline text-xl font-bold text-white">Thực thu 7 ngày</h2><p class="mt-1 text-xs text-slate-400">Đã trừ các khoản hoàn tiền xử lý.</p></div><span class="text-xs font-bold text-amber-300">VNĐ</span></div>
            <div class="mt-6 flex h-52 items-end gap-2 border-b border-slate-800">
                @foreach($chartData as $point)
                    @php($bar = max(0, $point['revenue']))
                    <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-2"><span class="text-[9px] text-slate-500">{{ number_format($bar / 1000, 0) }}k</span><div class="w-full rounded-t-lg bg-amber-400/80" style="height: {{ max(4, ($bar / $maxRevenue) * 100) }}%" title="{{ number_format($point['revenue'], 0, ',', '.') }}đ"></div><span class="text-[10px] text-slate-500">{{ $point['label'] }}</span></div>
                @endforeach
            </div>
        </section>
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
            <div class="flex items-center justify-between"><div><h2 class="font-headline text-xl font-bold text-white">Lấp đầy giờ cao điểm</h2><p class="mt-1 text-xs text-slate-400">Tỷ lệ thời lượng đã đặt trên tổng công suất sân hoạt động.</p></div><span class="text-xs font-bold text-violet-300">%</span></div>
            <div class="mt-6 flex h-52 items-end gap-2 border-b border-slate-800">
                @foreach($chartData as $point)
                    <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-2"><span class="text-[9px] text-slate-500">{{ $point['occupancy'] }}%</span><div class="w-full rounded-t-lg bg-violet-400/80" style="height: {{ max(4, $point['occupancy']) }}%" title="{{ $point['occupancy'] }}%"></div><span class="text-[10px] text-slate-500">{{ $point['label'] }}</span></div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6 lg:col-span-2">
            <h2 class="font-headline text-xl font-bold text-white">Tổng quan theo cụm sân</h2><p class="mt-1 text-xs text-slate-400">Tiền thu và lượt đặt sân trong ngày hôm nay.</p>
            <div class="mt-5 space-y-3">
                @forelse($revenueByVenue as $venue)
                    <a href="{{ route('owner.dashboard', ['venue_id' => $venue['id'], 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="block rounded-xl border border-slate-800 bg-slate-950/60 p-4 hover:border-amber-400/50"><div class="flex items-center justify-between gap-3"><b class="text-sm text-white">{{ $venue['name'] }}</b><b class="text-sm text-amber-300">{{ number_format($venue['revenue'], 0, ',', '.') }}đ</b></div><div class="mt-2 flex flex-wrap gap-x-3 text-[11px] text-slate-500"><span>{{ $venue['bookings'] }} lượt đặt</span><span>Thu {{ number_format($venue['collected'], 0, ',', '.') }}đ</span><span>Hoàn {{ number_format($venue['refunded'], 0, ',', '.') }}đ</span></div></a>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-500">Chưa có cụm sân.</div>
                @endforelse
            </div>
        </section>
        <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 lg:col-span-3">
            <div class="border-b border-slate-800 p-6"><h2 class="font-headline text-xl font-bold text-white">Nhật ký dòng tiền</h2><p class="mt-1 text-xs text-slate-400">Khoảng {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }} · tối đa 200 giao dịch mới nhất.</p></div>
            <div class="max-h-[540px] overflow-auto">
                <table class="w-full min-w-[850px] text-left text-xs"><thead class="sticky top-0 bg-slate-950 text-[10px] uppercase text-slate-500"><tr><th class="px-4 py-3">Thời điểm</th><th class="px-4 py-3">Cụm sân / khách</th><th class="px-4 py-3">Mã đơn / tham chiếu</th><th class="px-4 py-3">Loại</th><th class="px-4 py-3 text-right">Số tiền</th></tr></thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($cashLedger as $entry)
                            <tr><td class="whitespace-nowrap px-4 py-3 text-slate-400">{{ $entry['occurred_at']->format('d/m/Y H:i') }}</td><td class="px-4 py-3"><b class="block text-slate-200">{{ $entry['venue_name'] }}</b><span class="text-slate-500">{{ $entry['customer_name'] ?: 'Khách hàng' }}</span></td><td class="px-4 py-3"><b class="text-blue-300">{{ $entry['booking_code'] }}</b><span class="block font-mono text-[10px] text-slate-500">{{ $entry['reference'] }}</span></td><td class="px-4 py-3"><span class="rounded-full px-2 py-1 {{ $entry['kind'] === 'in' ? 'bg-emerald-400/10 text-emerald-300' : 'bg-rose-400/10 text-rose-300' }}">{{ $entry['method'] }}</span></td><td class="whitespace-nowrap px-4 py-3 text-right font-bold {{ $entry['kind'] === 'in' ? 'text-emerald-300' : 'text-rose-300' }}">{{ $entry['kind'] === 'in' ? '+' : '' }}{{ number_format($entry['amount'], 0, ',', '.') }}đ</td></tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">Không có giao dịch thu hoặc hoàn đã xử lý trong khoảng này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900">
        <div class="border-b border-slate-800 p-6"><h2 class="font-headline text-xl font-bold text-white">Đơn đặt sân gần đây</h2><p class="mt-1 text-xs text-slate-400">Các lượt đặt chưa bị hủy thuộc cụm sân đang lọc.</p></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-950/50 text-xs uppercase text-slate-500"><tr><th class="px-6 py-3">Mã đơn</th><th class="px-6 py-3">Khách hàng</th><th class="px-6 py-3">Cụm sân</th><th class="px-6 py-3">Ngày đặt</th><th class="px-6 py-3 text-right">Trạng thái</th></tr></thead><tbody class="divide-y divide-slate-800">
            @forelse($recentBookings as $booking)
                <tr><td class="px-6 py-4 font-mono font-bold text-blue-400">{{ $booking->booking_code }}</td><td class="px-6 py-4 text-slate-300">{{ $booking->user->name ?? 'Khách hàng' }}</td><td class="px-6 py-4 text-slate-400">{{ $booking->venue->name ?? '—' }}</td><td class="px-6 py-4 text-slate-400">{{ $booking->booking_date?->format('d/m/Y') }}</td><td class="px-6 py-4 text-right"><span class="rounded-full bg-slate-800 px-2.5 py-1 text-[10px] font-bold text-slate-300">{{ strtoupper(str_replace('_', ' ', $booking->status)) }}</span></td></tr>
            @empty
                <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">Chưa có đơn đặt sân.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
</div>
@endsection
