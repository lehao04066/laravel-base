@extends('layouts.admin')

@section('title', 'Quản lý hoàn tiền - GoSport')
@section('page_title', 'Quản lý hoàn tiền')

@section('content')
@php
    $statusLabels = [
        'pending' => 'Chờ xử lý',
        'approved' => 'Đã duyệt',
        'processed' => 'Đã hoàn',
        'rejected' => 'Đã từ chối',
    ];
    $gatewayLabels = [
        'wallet' => 'Ví GoSport',
        'vietqr' => 'VietQR',
        'vnpay' => 'VNPay',
        'cash' => 'Tiền mặt tại sân',
    ];
@endphp

<div class="space-y-6">
    <div>
        <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Booking / Payment</p>
        <h1 class="mt-1 text-2xl font-black text-slate-900">Quản lý hoàn tiền</h1>
        <p class="mt-1 text-sm text-slate-500">Theo dõi, duyệt và xác nhận các yêu cầu hoàn tiền của khách hàng.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.refunds.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_180px_180px_180px_auto]" novalidate>
            <input type="text" name="search" value="{{ $search }}" placeholder="Booking, payment, khách, cụm sân..." class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
            <select name="status" class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                <option value="all" @selected($status === 'all')>Tất cả trạng thái</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="approval" class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                <option value="all" @selected($approval === 'all')>Phản hồi chủ sân</option>
                <option value="confirmed" @selected($approval === 'confirmed')>Đã xác nhận</option>
                <option value="pending" @selected($approval === 'pending')>Chờ xác nhận</option>
                <option value="rejected" @selected($approval === 'rejected')>Đã từ chối</option>
            </select>
            <select name="date" class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:bg-white focus:outline-none">
                <option value="all" @selected($date === 'all')>Ngày yêu cầu</option>
                <option value="today" @selected($date === 'today')>Hôm nay</option>
                <option value="7d" @selected($date === '7d')>7 ngày qua</option>
                <option value="30d" @selected($date === '30d')>30 ngày qua</option>
            </select>
            <button class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white transition hover:bg-blue-700">
                <span class="material-symbols-outlined text-base">filter_alt</span>
                Lọc
            </button>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1450px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-4">Booking / Payment</th>
                        <th class="px-4 py-4">Khách hàng</th>
                        <th class="px-4 py-4">Tài khoản nhận tiền</th>
                        <th class="px-4 py-4">Owner xác nhận</th>
                        <th class="px-4 py-4">Số tiền</th>
                        <th class="px-4 py-4">Trạng thái</th>
                        <th class="px-4 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($refunds as $refund)
                        @php
                            $booking = $refund->booking;
                            $payment = $refund->paymentTransaction;
                            $gateway = $payment?->gateway;
                            $ownerConfirmed = in_array($refund->status, ['approved', 'processed'], true);
                            $refundPercentage = $payment && (float) $payment->amount > 0
                                ? min(100, round(((float) $refund->amount / (float) $payment->amount) * 100))
                                : 0;
                            $processedLabel = $gateway === 'wallet' ? 'Đã hoàn ví' : ($gateway === 'cash' ? 'Đã hoàn tiền mặt' : 'Đã hoàn tiền');
                        @endphp
                        <tr class="align-middle hover:bg-slate-50/70">
                            <td class="px-4 py-4">
                                <span class="block font-bold text-slate-900">{{ $booking?->booking_code ?? '—' }}</span>
                                <span class="mt-1 block text-[11px] text-slate-500">{{ $payment?->transaction_code ?? 'Chưa có mã giao dịch' }} · {{ $booking?->venue?->name ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="block font-semibold text-slate-800">{{ $booking?->customer_name ?? $booking?->user?->name ?? '—' }}</span>
                                <span class="mt-1 block text-[11px] text-slate-500">{{ $booking?->customer_phone ?? $booking?->user?->email ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="block font-semibold text-slate-700">{{ $gatewayLabels[$gateway] ?? ($gateway ?: '—') }}</span>
                                <span class="mt-1 block text-[11px] text-slate-500">{{ $payment?->gateway_transaction_id ?? 'Theo giao dịch nội bộ' }}</span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $refund->status === 'rejected' ? 'bg-rose-50 text-rose-700' : ($ownerConfirmed ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $refund->status === 'rejected' ? 'Đã từ chối' : ($ownerConfirmed ? 'Đã xác nhận' : 'Chưa xác nhận') }}
                                </span>
                                <span class="mt-1 block text-[11px] text-slate-500">
                                    {{ $refund->approved_at?->format('H:i:s d/m/Y') ?? $refund->created_at?->format('H:i:s d/m/Y') ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="block font-bold text-slate-900">{{ number_format((float) $refund->amount, 0, ',', '.') }} đ</span>
                                <span class="mt-1 block text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($refund->reason, 45) }}</span>
                                <span class="mt-1 inline-flex rounded-md px-2 py-1 text-[10px] font-bold {{ $refundPercentage > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    Hoàn {{ $refundPercentage }}%
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="font-bold {{ $refund->status === 'processed' ? 'text-emerald-600' : ($refund->status === 'rejected' ? 'text-rose-600' : 'text-amber-600') }}">
                                    {{ $refund->status === 'processed' ? $processedLabel : ($statusLabels[$refund->status] ?? $refund->status) }}
                                </span>
                                @if($refund->status === 'rejected' && $refund->rejection_reason)
                                    <span class="mt-1 block max-w-xs text-[11px] text-rose-600">{{ \Illuminate\Support\Str::limit($refund->rejection_reason, 55) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-right">
                                @if($booking)
                                    <a href="{{ route('admin.bookings.show', $booking->id) }}" title="Xem chi tiết refund" aria-label="Xem chi tiết refund" class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition hover:bg-blue-50 hover:text-blue-700">
                                        <span class="material-symbols-outlined text-lg">visibility</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-12 text-center text-sm text-slate-500">Chưa có yêu cầu hoàn tiền phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $refunds->links() }}</div>
    </div>
</div>
@endsection
