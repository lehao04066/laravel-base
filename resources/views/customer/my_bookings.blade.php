@extends('layouts.main')

@section('title', 'Đơn Đặt Sân Của Tôi - GoSport')

@section('content')
<div x-data="myBookingsApp()" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Lịch sử đặt sân</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-headline mt-1">Đơn Đặt Sân Của Tôi</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Theo dõi lịch đặt sân, vé điện tử và mã QR check-in.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('my-recurring-bookings') }}" class="px-4 py-2.5 border border-blue-200 bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs rounded-xl transition flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm">event_repeat</span>
                <span>Lịch định kỳ</span>
            </a>
            <a href="{{ route('home') }}" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm">add_circle</span>
                <span>Đặt Thêm Sân Mới</span>
            </a>
        </div>

        <a href="{{ route('my-bookings', ['tab' => 'completed']) }}" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 shrink-0 {{ $tab === 'completed' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            <span>Lịch Sử Đã Chơi</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'completed' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $completedCount }}</span>
        </a>
    </div>

    <!-- Filter Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-4 mb-8 overflow-x-auto">
        <a href="{{ route('my-bookings', ['tab' => 'upcoming']) }}" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 shrink-0 {{ $tab === 'upcoming' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            <span>Sắp diễn ra</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'upcoming' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $upcomingCount }}</span>
        </a>

        <a href="{{ route('my-bookings', ['tab' => 'cancelled']) }}" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 shrink-0 {{ $tab === 'cancelled' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            <span>Đã Hủy</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'cancelled' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $cancelledCount }}</span>
        </a>

        <a href="{{ route('my-bookings', ['tab' => 'all']) }}" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 shrink-0 {{ $tab === 'all' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            <span>Tất Cả</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $allCount }}</span>
        </a>
    </div>

    <!-- Bookings List -->
    @if($bookings->isEmpty())
        <div class="bg-white rounded-3xl p-12 text-center border border-slate-200">
            <span class="material-symbols-outlined text-5xl text-slate-300 mb-3">confirmation_number</span>
            <h3 class="text-base font-bold text-slate-800">Không có đơn đặt sân nào trong mục này</h3>
            <p class="text-xs text-slate-500 mt-1">Bạn chưa có đơn đặt sân nào tương ứng.</p>
            <a href="{{ route('home') }}" class="inline-block mt-4 px-5 py-2.5 bg-blue-600 text-white text-xs font-semibold rounded-xl">Khám phá và đặt sân ngay</a>
        </div>
    @else
        <div class="space-y-6">
            @foreach($bookings as $booking)
                @php
                    $cancellationPolicy = $booking->cancellation_policy;
                    $estimatedRefund = $cancellationPolicy['refund_eligible']
                        ? round((float) $booking->paid_amount * (float) $cancellationPolicy['refund_percentage'] / 100, 0)
                        : 0;
                    $paymentMethodLabels = [
                        'wallet' => 'Ví GoSport',
                        'vnpay' => 'VNPay',
                        'vietqr' => 'VietQR',
                        'cash' => 'Tiền mặt tại sân',
                        'pay_at_venue' => 'Thanh toán tại sân khi nhận sân',
                    ];
                @endphp
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-md hover:shadow-lg transition">
                    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 pb-6 border-b border-slate-100">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">sports_tennis</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-headline font-bold text-lg text-slate-900">{{ $booking->venue->name ?? 'Cụm sân' }}</span>
                                    @if($booking->status === 'confirmed')
                                        @if($booking->payment_status === 'paid')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">Đã thanh toán</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">Chưa xác nhận</span>
                                        @endif
                                    @elseif($booking->status === 'cancelled')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">Đã Hủy</span>
                                    @elseif($booking->status === 'expired')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-700">Hết hạn thanh toán</span>
                                    @elseif($booking->status === 'pending_payment')
                                        @if($booking->created_at->gt(now()->subMinutes((int) config('booking.payment_hold_minutes', 3))))
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">Đang giữ sân</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-700">Hết hạn thanh toán</span>
                                        @endif
                                    @elseif($booking->status === 'checked_in')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-violet-100 text-violet-800">Đã Check-in</span>
                                    @elseif($booking->status === 'completed')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-700">Đã Hoàn Thành</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">{{ $booking->status }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 mt-1">Mã đơn: <strong class="text-slate-800 font-mono">{{ $booking->booking_code }}</strong> • Ngày đặt: {{ $booking->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>

                        <!-- Date & Pricing -->
                        <div class="flex items-center gap-6">
                            <div class="text-left lg:text-right">
                                <span class="text-[11px] text-slate-400 block">Ngày thi đấu</span>
                                <span class="text-base font-bold text-blue-600 font-headline">{{ $booking->booking_date->format('d/m/Y') }}</span>
                            </div>
                            <div class="text-left lg:text-right">
                                <span class="text-[11px] text-slate-400 block">Thanh toán tại sân</span>
                                <span class="text-xl font-black text-slate-900 font-headline">{{ number_format($booking->final_amount, 0, ',', '.') }} đ</span>
                            </div>
                        </div>
                    </div>

                    <!-- Booked Slots -->
                    <div class="py-4 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        @foreach($booking->items as $item)
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm text-blue-600">check_circle</span>
                                    <div>
                                        <strong class="text-slate-800">{{ $item->court->name ?? 'Sân con' }}</strong>
                                        <span class="text-slate-500 block">{{ \App\Support\CourtTime::display($item->start_time) }} - {{ \App\Support\CourtTime::display($item->end_time) }} ({{ $item->duration_minutes }} phút)</span>
                                    </div>
                                </div>
                                <span class="font-bold text-slate-800">{{ number_format($item->amount, 0, ',', '.') }} đ</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <h3 class="text-xs font-bold text-slate-700">Thời gian thanh toán</h3>
                        @if($booking->paymentTransactions->isNotEmpty())
                            <div class="mt-2 space-y-2">
                                @foreach($booking->paymentTransactions as $payment)
                                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-xs">
                                        <span class="text-slate-600">
                                            {{ ['deposit' => 'Thanh toán cọc', 'balance' => 'Thanh toán phần còn lại', 'full' => 'Thanh toán toàn bộ'][$payment->payment_phase] ?? 'Thanh toán' }}
                                            · {{ ['vnpay' => 'VNPay', 'vietqr' => 'VietQR', 'wallet' => 'Ví GoSport', 'cash' => 'Tiền mặt'][$payment->gateway] ?? strtoupper($payment->gateway) }}
                                            · {{ number_format((float) $payment->amount, 0, ',', '.') }} đ
                                        </span>
                                        <time class="font-semibold text-slate-800">
                                            {{ $payment->paid_at?->format('H:i d/m/Y') ?? 'Chưa lưu thời gian' }}
                                        </time>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-1 text-xs text-slate-500">Chưa ghi nhận khoản thanh toán thành công.</p>
                        @endif
                    </div>

                    <!-- Actions -->
                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-4">
                        <div class="text-xs text-slate-500">
                            Hình thức: <span class="font-semibold text-slate-700">{{ $paymentMethodLabels[$booking->payment_method] ?? 'Thanh toán tại sân khi nhận sân' }}</span>
                        </div>

                        <div class="flex items-center gap-4 text-xs">
                            <a href="{{ route('support.index', ['booking_id' => $booking->id]) }}" class="text-amber-700 hover:text-amber-800 hover:underline font-bold flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">support_agent</span>
                                <span>Khiếu nại</span>
                            </a>
                            @if($booking->check_in_token && $booking->payment_status === 'paid' && $booking->status === 'confirmed')
                                <button type="button" @click="openQrModal(@js(route('my-bookings.qr', $booking->booking_code)), @js($booking->booking_code), @js($booking->venue->name ?? 'GoSport'))" class="text-violet-600 hover:text-violet-700 hover:underline font-bold flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">qr_code_2</span>
                                    <span>Xem mã QR check-in</span>
                                </button>
                            @elseif($booking->check_in_token && $booking->status === 'confirmed' && $booking->payment_status !== 'paid')
                                <span class="text-xs font-medium text-slate-400">Mã check-in hiện sau khi thanh toán đủ</span>
                            @endif
                            @if($booking->status === 'confirmed')
                                <button type="button" x-on:click='openCancelModal(@js([
                                    "action" => route("my-bookings.cancel", $booking->booking_code),
                                    "code" => $booking->booking_code,
                                    "venue" => $booking->venue->name ?? "GoSport",
                                    "message" => $cancellationPolicy["message"],
                                    "refundEligible" => $cancellationPolicy["refund_eligible"],
                                    "refundPercentage" => (float) $cancellationPolicy["refund_percentage"],
                                    "refundAmount" => $estimatedRefund,
                                    "rules" => $cancellationPolicy["rules"] ?? [],
                                ]))' class="text-rose-600 hover:text-rose-700 hover:underline font-semibold flex items-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-sm">cancel</span>
                                    <span>Hủy đặt sân</span>
                                </button>
                            @endif

                            <a href="{{ route('my-bookings.show', $booking->booking_code) }}" class="text-blue-600 hover:text-blue-700 hover:underline font-bold flex items-center gap-1">
                                <span>Xem chi tiết vé</span>
                                <span class="material-symbols-outlined text-sm">chevron_right</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach

            <!-- Pagination -->
            @if($bookings->hasPages())
                <div class="mt-6">
                    {{ $bookings->links() }}
                </div>
            @endif
        </div>
    @endif

<div x-cloak x-show="showQr" x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60" @click.self="closeQrModal()">
    <div class="w-full max-w-sm rounded-3xl bg-white p-7 text-center shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-extrabold text-slate-900">Vé điện tử QR</h2>
            <button type="button" @click="closeQrModal()" class="text-slate-400 hover:text-slate-700"><span class="material-symbols-outlined">close</span></button>
        </div>
        <p class="text-xs text-slate-500 mb-4" x-text="venue"></p>
        <div class="mx-auto w-fit rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            <img :src="qrUrl" alt="Mã QR check-in" class="w-52 h-52">
        </div>
        <p class="mt-4 text-xs text-slate-500">Mã đặt sân</p>
        <p class="font-mono font-bold text-slate-900" x-text="bookingCode"></p>
        <button type="button" @click="closeQrModal()" class="mt-5 w-full rounded-xl bg-blue-600 px-4 py-3 text-xs font-bold text-white hover:bg-blue-700">Đóng</button>
    </div>
</div>

<div x-cloak x-show="showCancel" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" @click.self="closeCancelModal()" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title">
    <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="cancel-modal-title" class="text-lg font-extrabold text-slate-900">Xác nhận hủy đơn</h2>
                <p class="mt-1 text-xs text-slate-500">Mã đơn: <strong class="font-mono text-slate-800" x-text="cancelBooking.code"></strong></p>
                <p class="mt-1 text-xs text-slate-500" x-text="cancelBooking.venue"></p>
            </div>
            <button type="button" @click="closeCancelModal()" class="text-slate-400 hover:text-slate-700" aria-label="Đóng">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-bold">Chính sách hủy và hoàn tiền</p>
            <p class="mt-1" x-text="cancelBooking.message"></p>
            <template x-if="cancelBooking.rules && cancelBooking.rules.length">
                <div class="mt-3 border-t border-amber-900/10 pt-3">
                    <p class="text-xs font-bold">Các mốc của cụm sân:</p>
                    <ul class="mt-1 space-y-1 text-xs"><template x-for="rule in cancelBooking.rules" :key="rule.min_hours_before_start"><li x-text="`Hủy trước ${rule.min_hours_before_start} giờ: hoàn ${Number(rule.refund_percentage)}%.`"></li></template></ul>
                </div>
            </template>
            <p x-show="cancelBooking.refundEligible" class="mt-2 font-bold">Dự kiến hoàn: <span x-text="formatMoney(cancelBooking.refundAmount)"></span> (<span x-text="cancelBooking.refundPercentage"></span>%).</p>
            <p x-show="!cancelBooking.refundEligible" class="mt-2 font-bold">Dự kiến hoàn: 0 đ.</p>
        </div>

        <p class="mt-4 text-sm text-slate-600">Sau khi xác nhận, đơn sẽ bị hủy, khung giờ được trả lại và khoản hoàn theo chính sách sẽ tự cộng vào Ví GoSport của bạn.</p>

        <form method="POST" :action="cancelBooking.action" class="mt-6 flex justify-end gap-2">
            @csrf
            <input type="hidden" name="reason" value="Khách hàng chủ động yêu cầu hủy trên website">
            <button type="button" @click="closeCancelModal()" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50">Quay lại</button>
            <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-rose-700">Xác nhận hủy đơn</button>
        </form>
    </div>
</div>

<script>
    function myBookingsApp() {
        return {
            showQr: false, bookingCode: '', venue: '', qrUrl: '',
            showCancel: false,
            cancelBooking: { action: '', code: '', venue: '', message: '', refundEligible: false, refundPercentage: 0, refundAmount: 0, rules: [] },
            openQrModal(url, code, venue) { this.qrUrl = url; this.bookingCode = code; this.venue = venue; this.showQr = true; },
            closeQrModal() { this.showQr = false; },
            openCancelModal(booking) { this.cancelBooking = booking; this.showCancel = true; },
            closeCancelModal() { this.showCancel = false; },
            formatMoney(value) { return new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + ' đ'; }
        };
    }
</script>
</div>
@endsection
