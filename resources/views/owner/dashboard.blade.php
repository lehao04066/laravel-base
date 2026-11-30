@extends('layouts.owner')

@section('title', 'Trang chủ chủ sân - GoSport')

@section('content')
<div class="space-y-8">
    <div><p class="text-xs font-bold uppercase tracking-[.2em] text-amber-400">OWNER CENTER</p><h1 class="mt-2 font-headline text-3xl font-bold text-white">Trang chủ sân</h1><p class="mt-2 text-sm text-slate-400">Theo dõi nhanh tình hình vận hành các cụm sân của bạn.</p></div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Cụm sân</p><b class="mt-3 block text-3xl text-white">{{ $stats['venues'] }}</b></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Sân đang hoạt động</p><b class="mt-3 block text-3xl text-emerald-400">{{ $stats['courts'] }}</b></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Tổng đơn</p><b class="mt-3 block text-3xl text-blue-400">{{ $stats['bookings'] }}</b></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><p class="text-xs font-bold text-slate-400">Đơn hôm nay</p><b class="mt-3 block text-3xl text-violet-400">{{ $stats['today'] }}</b></div>
        <div class="col-span-2 rounded-2xl border border-amber-400/30 bg-amber-400/10 p-5 lg:col-span-1"><p class="text-xs font-bold text-amber-300">Doanh thu đã thanh toán</p><b class="mt-3 block text-2xl text-amber-300">{{ number_format($stats['revenue'], 0, ',', '.') }}đ</b></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6 lg:col-span-2"><h2 class="font-headline text-xl font-bold text-white">Cụm sân của tôi</h2><div class="mt-5 space-y-3">@forelse($venues as $venue)<div class="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 p-4"><div><b class="block text-sm text-white">{{ $venue->name }}</b><span class="mt-1 block text-xs text-slate-400">{{ $venue->address ?: 'Chưa cập nhật địa chỉ' }}</span></div><span class="rounded-full bg-emerald-400/10 px-3 py-1 text-xs font-bold text-emerald-300">{{ $venue->courts_count }} sân</span></div>@empty<div class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-500">Chưa có cụm sân được gán.</div>@endforelse</div></section>
        <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 lg:col-span-3"><div class="border-b border-slate-800 p-6"><h2 class="font-headline text-xl font-bold text-white">Đơn đặt sân gần đây</h2><p class="mt-1 text-xs text-slate-400">Các đơn thuộc cụm sân của bạn.</p></div><div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-950/50 text-xs uppercase text-slate-500"><tr><th class="px-6 py-3">Mã đơn</th><th class="px-6 py-3">Khách hàng</th><th class="px-6 py-3">Cụm sân</th><th class="px-6 py-3 text-right">Trạng thái</th></tr></thead><tbody class="divide-y divide-slate-800">@forelse($recentBookings as $booking)<tr><td class="px-6 py-4 font-mono font-bold text-blue-400">{{ $booking->booking_code }}</td><td class="px-6 py-4 text-slate-300">{{ $booking->user->name ?? 'Khách hàng' }}</td><td class="px-6 py-4 text-slate-400">{{ $booking->venue->name ?? '—' }}</td><td class="px-6 py-4 text-right"><span class="rounded-full bg-slate-800 px-2.5 py-1 text-[10px] font-bold text-slate-300">{{ strtoupper(str_replace('_', ' ', $booking->status)) }}</span></td></tr>@empty<tr><td colspan="4" class="px-6 py-10 text-center text-slate-500">Chưa có đơn đặt sân.</td></tr>@endforelse</tbody></table></div></section>
    </div>
</div>
@endsection
