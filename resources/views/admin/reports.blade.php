@extends('layouts.admin')

@section('title', 'Báo Cáo - GoSport Admin')
@section('page_title', 'Báo Cáo Doanh Thu & Lấp Đầy')

@php
    $exportQuery = request()->only(['from', 'to', 'group', 'venue_id']);
@endphp

@section('content')
<div class="space-y-6">
    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <label class="text-xs font-bold text-slate-600">Từ ngày <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block rounded-xl border-slate-200 text-sm"></label>
        <label class="text-xs font-bold text-slate-600">Đến ngày <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block rounded-xl border-slate-200 text-sm"></label>
        <label class="text-xs font-bold text-slate-600">Nhóm theo
            <select name="group" class="mt-1 block rounded-xl border-slate-200 text-sm">
                <option value="day" @selected($group === 'day')>Ngày</option>
                <option value="month" @selected($group === 'month')>Tháng</option>
            </select>
        </label>
        <label class="text-xs font-bold text-slate-600">Cụm sân
            <select name="venue_id" class="mt-1 block rounded-xl border-slate-200 text-sm">
                <option value="">Tất cả cụm được quản lý</option>
                @foreach($venues as $item)
                    <option value="{{ $item->id }}" @selected($venue?->id === $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Xem báo cáo</button>
    </form>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-bold">Doanh thu theo {{ $group === 'month' ? 'tháng' : 'ngày' }}</h3>
                <a href="{{ route('admin.reports.export', $exportQuery + ['type' => 'revenue']) }}" class="text-xs font-bold text-emerald-700">Xuất Excel</a>
            </div>
            <table class="w-full text-sm">
                <thead class="text-xs text-slate-500"><tr><th class="text-left">Kỳ</th><th class="text-right">Số đơn</th><th class="text-right">Doanh thu</th></tr></thead>
                <tbody>
                    @forelse($revenue as $row)
                        <tr><td>{{ $row['period'] }}</td><td class="text-right">{{ $row['bookings'] }}</td><td class="text-right font-bold">{{ number_format($row['revenue'], 0, ',', '.') }} đ</td></tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-slate-400">Chưa có đơn đã thanh toán.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr class="border-t font-black"><td>Tổng</td><td class="text-right">{{ $revenue->sum('bookings') }}</td><td class="text-right">{{ number_format($revenue->sum('revenue'), 0, ',', '.') }} đ</td></tr></tfoot>
            </table>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h3 class="mb-1 font-bold">So sánh hiệu quả cụm sân</h3>
            <p class="mb-3 text-xs text-slate-500">Xếp hạng theo doanh thu đã thanh toán đủ; tỷ lệ lấp đầy đã trừ thời gian bảo trì.</p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs text-slate-500"><tr><th class="text-left">Cụm sân</th><th class="text-right">Đơn đã thanh toán</th><th class="text-right">Doanh thu</th><th class="text-right">Lấp đầy</th></tr></thead>
                    <tbody>
                        @forelse($venueComparison as $row)
                            <tr class="border-t border-slate-100"><td class="py-2 font-semibold">{{ $row['venue'] }}</td><td class="text-right">{{ $row['paid_bookings'] }}</td><td class="text-right font-bold">{{ number_format($row['revenue'], 0, ',', '.') }} đ</td><td class="text-right">{{ number_format($row['occupancy'], 1) }}%</td></tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-center text-slate-400">Chưa có dữ liệu cụm sân.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t font-black"><tr><td>Tổng các cụm</td><td class="text-right">{{ $venueComparison->sum('paid_bookings') }}</td><td class="text-right">{{ number_format($venueComparison->sum('revenue'), 0, ',', '.') }} đ</td><td class="text-right">—</td></tr></tfoot>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-bold">Doanh thu theo sân con</h3>
                <a href="{{ route('admin.reports.export', $exportQuery + ['type' => 'court']) }}" class="text-xs font-bold text-emerald-700">Xuất Excel</a>
            </div>
            <table class="w-full text-sm">
                <thead class="text-xs text-slate-500"><tr><th class="text-left">Sân</th><th class="text-left">Cụm</th><th class="text-right">Doanh thu</th></tr></thead>
                <tbody>
                    @foreach($courtRevenue as $row)
                        <tr><td>{{ $row['court'] }}</td><td>{{ $row['venue'] }}</td><td class="text-right font-bold">{{ number_format($row['revenue'], 0, ',', '.') }} đ</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-bold">Tỷ lệ lấp đầy theo khung giờ · {{ $occupancyVenue?->name }}</h3>
                <a href="{{ route('admin.reports.export', $exportQuery + ['type' => 'occupancy']) }}" class="text-xs font-bold text-emerald-700">Xuất Excel</a>
            </div>
            <p class="mb-2 text-[11px] text-slate-400">Giờ bảo trì đã được trừ khỏi giờ khả dụng.</p>
            @foreach($occupancy['by_hour'] as $row)
                <div class="flex items-center gap-2 text-xs">
                    <span class="w-12">{{ $row['hour'] }}</span>
                    <div class="h-3 flex-1 rounded bg-slate-100"><div class="h-3 rounded bg-blue-500" style="width: {{ $row['rate'] }}%"></div></div>
                    <span class="w-12 text-right font-bold">{{ $row['rate'] }}%</span>
                </div>
            @endforeach
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="mb-3 font-bold">Tỷ lệ lấp đầy theo sân</h3>
            @foreach($occupancy['by_court'] as $row)
                <div class="flex items-center gap-2 text-xs">
                    <span class="w-32 truncate">{{ $row['court'] }}</span>
                    <div class="h-3 flex-1 rounded bg-slate-100"><div class="h-3 rounded bg-emerald-500" style="width: {{ $row['rate'] }}%"></div></div>
                    <span class="w-12 text-right font-bold">{{ $row['rate'] }}%</span>
                </div>
            @endforeach
        </section>
    </div>
</div>
@endsection
