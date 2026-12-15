@extends('layouts.admin')

@section('title', 'Công Nợ - GoSport Admin')
@section('page_title', 'Công Nợ Đơn Đặt Sân')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Tổng còn nợ (trang này): <b class="text-rose-600">{{ number_format($totalDebt, 0, ',', '.') }} đ</b></p>
        <form method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Mã đơn / SĐT" class="rounded-xl border-slate-200 text-sm">
            <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Tìm</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Mã đơn</th>
                    <th class="px-4 py-3 text-left">Khách</th>
                    <th class="px-4 py-3 text-left">Cụm sân</th>
                    <th class="px-4 py-3 text-left">Ngày</th>
                    <th class="px-4 py-3 text-right">Tổng</th>
                    <th class="px-4 py-3 text-right">Đã trả</th>
                    <th class="px-4 py-3 text-right">Còn nợ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($bookings as $booking)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.bookings.show', $booking->id) }}" class="font-mono font-bold text-blue-700">{{ $booking->booking_code }}</a></td>
                        <td class="px-4 py-3">{{ $booking->customer_name ?? $booking->user?->name }} <span class="text-xs text-slate-400">{{ $booking->customer_phone ?? $booking->user?->phone }}</span></td>
                        <td class="px-4 py-3">{{ $booking->venue->name }}</td>
                        <td class="px-4 py-3">{{ $booking->booking_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($booking->final_amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $booking->paid_sum, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-bold text-rose-600">{{ number_format(max(0, $booking->final_amount - $booking->paid_sum), 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-slate-500">Không có đơn nào còn nợ.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $bookings->links() }}
</div>
@endsection
