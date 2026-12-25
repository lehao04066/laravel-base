@extends('layouts.admin')

@section('title', 'Báo Cáo - GoSport Admin')
@section('page_title', 'Báo Cáo Doanh Thu & Lấp Đầy')

@php
    $exportQuery = request()->only(['from', 'to', 'group', 'venue_id']);
    $totalRevenue = (float) $revenue->sum('revenue');
    $totalPaidBookings = (int) $revenue->sum('bookings');
    $averageBookingValue = $totalPaidBookings > 0 ? $totalRevenue / $totalPaidBookings : 0;
    $availableMinutes = (int) $occupancy['by_hour']->sum('available_minutes');
    $bookedMinutes = (int) $occupancy['by_hour']->sum('booked_minutes');
    $occupancyRate = $availableMinutes > 0 ? $bookedMinutes / $availableMinutes * 100 : 0;
    $maxPeriodRevenue = max(1, (float) ($revenue->max('revenue') ?? 0));
@endphp

@section('content')
<div class="space-y-6">
    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-br from-white via-white to-blue-50 shadow-sm">
        <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div class="flex items-start gap-4">
                <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-600/20">
                    <span class="material-symbols-outlined text-2xl">monitoring</span>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-700">Tổng quan vận hành</p>
                    <h1 class="mt-1 font-headline text-xl font-extrabold text-slate-900 sm:text-2xl">Doanh thu &amp; tỷ lệ lấp đầy</h1>
                    <p class="mt-1 text-xs text-slate-500">{{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }} · {{ $venue?->name ?? 'Tất cả cụm sân được quản lý' }}</p>
                </div>
            </div>
            <div class="flex w-fit items-center gap-2 rounded-xl border border-blue-100 bg-white/80 px-3 py-2 text-xs font-semibold text-slate-600">
                <span class="material-symbols-outlined text-base text-blue-600">payments</span>
                Doanh thu chỉ tính đơn đã thanh toán
            </div>
        </div>
    </section>

    <form method="GET" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800">
            <span class="material-symbols-outlined text-lg text-slate-500">filter_alt</span>
            Bộ lọc báo cáo
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
            <label class="text-xs font-bold text-slate-600">Từ ngày
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block h-10 w-full rounded-xl border-slate-200 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="text-xs font-bold text-slate-600">Đến ngày
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block h-10 w-full rounded-xl border-slate-200 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="text-xs font-bold text-slate-600">Gom số liệu theo
                <select name="group" class="mt-1 block h-10 w-full rounded-xl border-slate-200 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    <option value="day" @selected($group === 'day')>Từng ngày</option>
                    <option value="month" @selected($group === 'month')>Từng tháng</option>
                </select>
            </label>
            <label class="text-xs font-bold text-slate-600">Cụm sân
                <select name="venue_id" class="mt-1 block h-10 w-full rounded-xl border-slate-200 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Tất cả cụm được quản lý</option>
                    @foreach($venues as $item)
                        <option value="{{ $item->id }}" @selected($venue?->id === $item->id)>{{ $item->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700">
                <span class="material-symbols-outlined text-base">refresh</span> Cập nhật báo cáo
            </button>
        </div>
    </form>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Tổng doanh thu</span>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><span class="material-symbols-outlined">payments</span></span>
            </div>
            <p class="mt-3 font-headline text-2xl font-extrabold tabular-nums text-emerald-700">{{ number_format($totalRevenue, 0, ',', '.') }} <span class="text-sm">đ</span></p>
            <p class="mt-1 text-[11px] text-slate-500">Trong khoảng thời gian đang chọn</p>
        </article>
        <article class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Đơn đã thanh toán</span>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-blue-50 text-blue-700"><span class="material-symbols-outlined">receipt_long</span></span>
            </div>
            <p class="mt-3 font-headline text-2xl font-extrabold tabular-nums text-slate-900">{{ number_format($totalPaidBookings, 0, ',', '.') }} <span class="text-sm">đơn</span></p>
            <p class="mt-1 text-[11px] text-slate-500">Không tính đơn đã hủy hoặc hết hạn</p>
        </article>
        <article class="rounded-2xl border border-violet-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Trung bình mỗi đơn</span>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-violet-50 text-violet-700"><span class="material-symbols-outlined">price_check</span></span>
            </div>
            <p class="mt-3 font-headline text-2xl font-extrabold tabular-nums text-violet-700">{{ number_format($averageBookingValue, 0, ',', '.') }} <span class="text-sm">đ</span></p>
            <p class="mt-1 text-[11px] text-slate-500">Doanh thu chia cho số đơn đã thanh toán</p>
        </article>
        <article class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Lấp đầy {{ $occupancyVenue?->name ? '· '.$occupancyVenue->name : '' }}</span>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-700"><span class="material-symbols-outlined">calendar_month</span></span>
            </div>
            <p class="mt-3 font-headline text-2xl font-extrabold tabular-nums text-amber-700">{{ number_format($occupancyRate, 1, ',', '.') }}%</p>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-amber-100"><div class="h-full rounded-full bg-amber-500" style="width: {{ min(100, max(0, $occupancyRate)) }}%"></div></div>
        </article>
    </section>

    <section class="grid gap-5 xl:grid-cols-12">
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-headline text-base font-bold text-slate-900">Doanh thu theo {{ $group === 'month' ? 'tháng' : 'ngày' }}</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $revenue->count() }} kỳ · Tổng {{ number_format($totalRevenue, 0, ',', '.') }} đ</p>
                </div>
                <a href="{{ route('admin.reports.export', $exportQuery + ['type' => 'revenue']) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800 transition hover:bg-emerald-100">
                    <span class="material-symbols-outlined text-base">download</span> Xuất Excel
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-3 text-left">Kỳ báo cáo</th><th class="px-3 py-3 text-right">Đơn</th><th class="px-5 py-3 text-right">Doanh thu</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($revenue as $row)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-700"><span class="material-symbols-outlined text-base">calendar_today</span></span>
                                        <span class="font-semibold text-slate-800">{{ $row['period'] }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 text-right font-medium tabular-nums text-slate-600">{{ number_format($row['bookings'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <span class="block whitespace-nowrap font-bold tabular-nums text-slate-900">{{ number_format($row['revenue'], 0, ',', '.') }} đ</span>
                                    <span class="ml-auto mt-1 block h-1.5 max-w-36 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full bg-blue-500" style="width: {{ min(100, max(2, (float) $row['revenue'] / $maxPeriodRevenue * 100)) }}%"></span></span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-12 text-center"><span class="material-symbols-outlined text-3xl text-slate-300">bar_chart</span><p class="mt-2 text-sm font-semibold text-slate-500">Chưa có doanh thu trong kỳ này</p></td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t border-slate-200 bg-slate-50">
                        <tr><td class="px-5 py-3 text-xs font-extrabold uppercase text-slate-700">Tổng cộng</td><td class="px-3 py-3 text-right font-extrabold tabular-nums text-slate-800">{{ number_format($totalPaidBookings, 0, ',', '.') }}</td><td class="px-5 py-3 text-right font-headline text-sm font-extrabold tabular-nums text-emerald-700">{{ number_format($totalRevenue, 0, ',', '.') }} đ</td></tr>
                    </tfoot>
                </table>
            </div>
        </article>

        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-5">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-headline text-base font-bold text-slate-900">So sánh cụm sân</h2>
                <p class="mt-0.5 text-[11px] text-slate-500">Xếp theo doanh thu đã thanh toán · bảo trì đã trừ khỏi giờ khả dụng</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($venueComparison as $row)
                    <div class="px-5 py-3.5">
                        <div class="flex items-start gap-3">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl {{ $loop->iteration <= 3 ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' }} text-xs font-extrabold">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                    <p class="truncate text-xs font-bold text-slate-800">{{ $row['venue'] }}</p>
                                    <p class="whitespace-nowrap text-xs font-extrabold tabular-nums text-emerald-700">{{ number_format($row['revenue'], 0, ',', '.') }} đ</p>
                                </div>
                                <div class="mt-2 flex items-center gap-2">
                                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-blue-500" style="width: {{ min(100, max(0, (float) $row['occupancy'])) }}%"></div></div>
                                    <span class="w-10 text-right text-[10px] font-bold tabular-nums text-blue-700">{{ number_format($row['occupancy'], 1, ',', '.') }}%</span>
                                </div>
                                <p class="mt-1 text-[10px] text-slate-500">{{ number_format($row['paid_bookings'], 0, ',', '.') }} đơn đã thanh toán</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center text-sm text-slate-500">Chưa có dữ liệu cụm sân.</div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="grid gap-5 xl:grid-cols-2">
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div><h2 class="font-headline text-base font-bold text-slate-900">Doanh thu theo sân con</h2><p class="mt-0.5 text-[11px] text-slate-500">Tiền đơn được chia theo tỷ lệ từng sân</p></div>
                <a href="{{ route('admin.reports.export', $exportQuery + ['type' => 'court']) }}" class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100"><span class="material-symbols-outlined text-base">download</span> Excel</a>
            </div>
            <div class="max-h-80 overflow-auto">
                <table class="w-full min-w-[460px] text-xs">
                    <thead class="sticky top-0 bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3 text-left">Sân con</th><th class="px-3 py-3 text-left">Cụm sân</th><th class="px-5 py-3 text-right">Doanh thu</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($courtRevenue as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-bold text-slate-800">{{ $row['court'] }}</td>
                                <td class="px-3 py-3 text-slate-500">{{ $row['venue'] }}</td>
                                <td class="px-5 py-3 text-right font-bold tabular-nums text-slate-900">{{ number_format($row['revenue'], 0, ',', '.') }} đ</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-10 text-center text-slate-500">Chưa có doanh thu theo sân con.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div><h2 class="font-headline text-base font-bold text-slate-900">Lấp đầy theo khung giờ</h2><p class="mt-0.5 text-[11px] text-slate-500">{{ $occupancyVenue?->name ?? 'Chưa chọn cụm sân' }} · thời gian bảo trì đã loại trừ</p></div>
                <a href="{{ route('admin.reports.export', $exportQuery + ['type' => 'occupancy']) }}" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] font-bold text-blue-800 hover:bg-blue-100"><span class="material-symbols-outlined text-base">download</span> Excel</a>
            </div>
            <div class="max-h-80 space-y-3 overflow-y-auto p-5">
                @forelse($occupancy['by_hour'] as $row)
                    @php $barRate = min(100, max(0, (float) $row['rate'])); @endphp
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3 text-[11px]">
                            <span class="w-16 font-bold tabular-nums text-slate-700">{{ $row['hour'] }}</span>
                            <span class="flex-1 text-slate-400">{{ number_format($row['booked_minutes'], 0, ',', '.') }} / {{ number_format($row['available_minutes'], 0, ',', '.') }} phút</span>
                            <span class="w-12 text-right font-extrabold tabular-nums {{ $barRate >= 75 ? 'text-emerald-700' : ($barRate >= 40 ? 'text-blue-700' : 'text-slate-600') }}">{{ number_format($barRate, 1, ',', '.') }}%</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $barRate >= 75 ? 'bg-emerald-500' : ($barRate >= 40 ? 'bg-blue-500' : 'bg-slate-400') }}" style="width: {{ $barRate }}%"></div></div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">Chưa có dữ liệu lấp đầy theo giờ.</p>
                @endforelse
            </div>
        </article>

        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-headline text-base font-bold text-slate-900">Lấp đầy theo sân</h2>
                <p class="mt-0.5 text-[11px] text-slate-500">{{ $occupancyVenue?->name ?? 'Chưa chọn cụm sân' }} · tỷ lệ dựa trên phút đã đặt / phút khả dụng</p>
            </div>
            <div class="grid gap-x-8 gap-y-5 p-5 sm:grid-cols-2">
                @forelse($occupancy['by_court'] as $row)
                    @php $courtRate = min(100, max(0, (float) $row['rate'])); @endphp
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <span class="truncate text-xs font-bold text-slate-700">{{ $row['court'] }}</span>
                            <span class="shrink-0 text-xs font-extrabold tabular-nums text-violet-700">{{ number_format($courtRate, 1, ',', '.') }}%</span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-violet-50"><div class="h-full rounded-full bg-gradient-to-r from-violet-500 to-blue-500" style="width: {{ $courtRate }}%"></div></div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-500">Chưa có dữ liệu lấp đầy theo sân.</p>
                @endforelse
            </div>
        </article>
    </section>
</div>
@endsection
