@extends('layouts.admin')

@section('title', 'Khách Hàng '.$customer->name.' - GoSport Admin')
@section('page_title', 'Hồ Sơ Khách Hàng')

@php
    $statusLabels = [
        'pending_payment' => 'Chờ thanh toán', 'confirmed' => 'Chưa xác nhận', 'checked_in' => 'Đã đến',
        'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy', 'expired' => 'Hết hạn', 'no_show' => 'Không đến',
    ];
@endphp

@section('content')
<div class="space-y-6">
    <a href="{{ route('admin.crm.index') }}" class="text-sm font-semibold text-slate-500">← Danh sách khách hàng</a>

    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-lg font-black text-slate-900">{{ $customer->name }}</p>
            <p class="text-sm text-slate-500">{{ $customer->phone }} · {{ $customer->email }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase text-slate-400">Số đơn</p>
            <p class="text-3xl font-black text-blue-600">{{ $bookings->total() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase text-slate-400">Số lần không đến</p>
            <p class="text-3xl font-black text-rose-600">{{ $noShowCount }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr><th class="px-4 py-3 text-left">Mã đơn</th><th class="px-4 py-3 text-left">Ngày</th><th class="px-4 py-3 text-left">Sân</th><th class="px-4 py-3 text-left">Trạng thái</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($bookings as $booking)
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('admin.bookings.show', $booking->id) }}" class="font-mono font-bold text-blue-700">{{ $booking->booking_code }}</a></td>
                            <td class="px-4 py-3">{{ $booking->booking_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">{{ $booking->venue->name }} · {{ $booking->items->map(fn ($item) => $item->court->name.' '.substr($item->start_time, 0, 5))->join(', ') }}</td>
                            <td class="px-4 py-3">{{ $booking->status === 'confirmed' && $booking->payment_status === 'paid' ? 'Đã thanh toán' : ($statusLabels[$booking->status] ?? $booking->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-6 text-center text-slate-500">Chưa có đơn nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $bookings->links() }}</div>
        </div>

        <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-bold">Ghi chú khách hàng</p>
            <form method="POST" action="{{ route('admin.customers.notes.store', $customer) }}" class="space-y-2">
                @csrf
                <select name="venue_id" class="w-full rounded-xl border-slate-200 text-sm">
                    @foreach($venues as $venue)
                        <option value="{{ $venue->id }}">{{ $venue->name }}</option>
                    @endforeach
                </select>
                <textarea name="note" rows="2" class="w-full rounded-xl border-slate-200 text-sm" placeholder="VD: thích sân 3, hay đến muộn..."></textarea>
                <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Thêm ghi chú</button>
            </form>
            @foreach($notes as $note)
                <div class="rounded-xl bg-slate-50 p-3 text-sm">
                    <p>{{ $note->note }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">{{ $note->author?->name }} · {{ $note->venue?->name }} · {{ $note->created_at->format('d/m/Y H:i') }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
