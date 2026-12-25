@extends('layouts.main')

@section('title', 'Chi Tiết Đơn Đặt Sân - ' . $booking->booking_code)

@php
    $estimatedRefund = $cancellationPolicy['refund_eligible']
        ? round((float) $paidAmount * (float) $cancellationPolicy['refund_percentage'] / 100, 0)
        : 0;
@endphp

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800">{{ session('error') }}</div>
    @endif
    <div class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/80 shadow-xl space-y-6">
        
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-6 border-b border-slate-200">
            <div>
                <a href="{{ route('my-bookings') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:underline mb-2">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    <span>Quay lại danh sách đơn</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-headline">Chi Tiết Đơn Đặt Sân</h1>
                <p class="text-xs text-slate-500 mt-1">Mã đơn đặt sân: <strong class="text-slate-900 font-mono text-sm">{{ $booking->booking_code }}</strong></p>
            </div>

            <div class="flex items-center gap-2">
                @if(in_array($booking->status, ['pending_payment', 'confirmed'], true) && $booking->items->count() === 1)
                    <a href="{{ route('my-bookings.reschedule', $booking->booking_code) }}" class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-xs font-bold text-blue-700 transition hover:bg-blue-100">
                        Đổi giờ / sân
                    </a>
                @endif
                @if($booking->status === 'confirmed')
                    @if($booking->payment_status === 'paid')
                        <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">ĐÃ THANH TOÁN</span>
                    @else
                        <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">CHƯA XÁC NHẬN</span>
                    @endif
                @elseif($booking->status === 'cancelled')
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                        ĐÃ HỦY
                    </span>
                @elseif($booking->status === 'expired')
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-200 text-slate-700">HẾT HẠN THANH TOÁN</span>
                @elseif($booking->status === 'pending_payment' && ! $holdExpired)
                    <span id="booking-hold-status" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">ĐANG GIỮ SÂN</span>
                @elseif($booking->status === 'pending_payment' && $holdExpired)
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-200 text-slate-700">HẾT HẠN THANH TOÁN</span>
                @elseif($booking->status === 'checked_in')
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-violet-100 text-violet-800">ĐÃ CHECK-IN</span>
                @elseif($booking->status === 'completed')
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-200 text-slate-700">ĐÃ HOÀN THÀNH</span>
                @else
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                        {{ strtoupper($booking->status) }}
                    </span>
                @endif
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                    {{ ['vnpay' => 'VNPAY', 'wallet' => 'VÍ GOSPORT', 'vietqr' => 'VIETQR', 'cash' => 'TIỀN MẶT TẠI SÂN', 'pay_at_venue' => 'THANH TOÁN TẠI SÂN'][$booking->payment_method] ?? 'THANH TOÁN TẠI SÂN' }}
                </span>
            </div>
        </div>

        <!-- Venue & Time Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 my-6">
            <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                <h3 class="font-bold text-slate-900 text-sm font-headline flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600 text-lg">stadium</span>
                    <span>Thông Tin Cụm Sân</span>
                </h3>
                <p class="text-base font-bold text-slate-800">{{ $booking->venue->name }}</p>
                <p class="text-xs text-slate-500 leading-relaxed">{{ $booking->venue->address }}, {{ $booking->venue->district }}, {{ $booking->venue->city }}</p>
                <p class="text-xs text-slate-500">Hotline: <strong class="text-slate-800">{{ $booking->venue->phone }}</strong></p>
            </div>

            <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                <h3 class="font-bold text-slate-900 text-sm font-headline flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600 text-lg">calendar_month</span>
                    <span>Lịch Thi Đấu</span>
                </h3>
                <p class="text-base font-bold text-blue-600 font-headline">Ngày {{ $booking->booking_date->format('d/m/Y') }}</p>
                <div class="space-y-1">
                    @foreach($booking->items as $item)
                        <div class="text-xs text-slate-700 flex justify-between">
                            <span>{{ $item->court->name ?? 'Sân' }}:</span>
                            <strong>{{ \App\Support\CourtTime::display($item->start_time) }} - {{ \App\Support\CourtTime::display($item->end_time) }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        @if($booking->services->isNotEmpty())
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-6">
                <h3 class="flex items-center gap-2 text-sm font-bold text-emerald-900">
                    <span class="material-symbols-outlined text-lg text-emerald-600">shopping_bag</span>
                    Dịch vụ đi kèm
                </h3>
                <div class="mt-3 space-y-2">
                    @foreach($booking->services as $service)
                        <div class="flex items-center justify-between gap-3 text-xs text-slate-700">
                            <span>{{ $service->product_name }} × {{ $service->quantity }}</span>
                            <strong>{{ number_format((float) $service->total_price, 0, ',', '.') }} đ</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Booking Code Presentation Banner -->
        <div class="p-6 rounded-2xl bg-gradient-to-br from-blue-900 via-indigo-950 to-slate-900 text-white text-center">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-300">Phiếu Nhận Sân GoSport</span>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-black font-mono tracking-wider text-emerald-400">
                    {{ $booking->booking_code }}
                </div>
                <p class="text-xs text-slate-300 mt-2">
                    {{ $booking->payment_status === 'paid' ? 'Xuất trình mã đơn tại quầy lễ tân để nhận sân.' : 'Xuất trình mã đơn tại quầy lễ tân để thanh toán và nhận sân.' }}
                </p>
            </div>
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 text-xs font-medium text-slate-200">
                <span class="material-symbols-outlined text-sm text-emerald-400">check_circle</span>
                <span>Trạng thái: {{ $booking->status === 'pending_payment' && $holdExpired ? 'Hết hạn thanh toán, sân đã mở lại' : ($booking->status === 'pending_payment' ? 'Đang giữ sân, chờ thanh toán' : ($booking->status === 'confirmed' ? ($booking->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa xác nhận') : ($booking->status === 'cancelled' ? 'Đơn đã hủy' : ($booking->status === 'expired' ? 'Hết hạn thanh toán, sân đã mở lại' : ($booking->status === 'checked_in' ? 'Đã check-in' : ($booking->status === 'completed' ? 'Đã hoàn thành' : $booking->status)))))) }}</span>
            </div>
        </div>

        @if($booking->status === 'pending_payment' && $holdExpiresAt && ! $holdExpired)
            <div id="booking-hold-notice" data-hold-expires-at="{{ $holdExpiresAt->getTimestamp() * 1000 }}" class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-center text-sm text-amber-900">
                Sân được giữ trong 3 phút. Vui lòng hoàn tất thanh toán trong <strong id="booking-hold-countdown" class="font-mono text-base">03:00</strong>; hết giờ, sân sẽ được mở lại.
            </div>
        @elseif($booking->status === 'expired' || ($booking->status === 'pending_payment' && $holdExpired))
            <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-center text-sm text-slate-700">
                Đã hết 3 phút giữ sân mà chưa thanh toán. Khung giờ này đã được mở lại để khách khác đặt.
            </div>
        @endif

        @if($booking->check_in_token && $booking->payment_status === 'paid' && $booking->status === 'confirmed')
            <div class="p-6 rounded-2xl bg-violet-50 border border-violet-100 text-center">
                <h3 class="font-bold text-violet-900 text-sm">Mã QR check-in</h3>
                <p class="text-xs text-violet-700 mt-1 mb-4">Xuất trình mã này tại quầy để nhận sân nhanh hơn.</p>
                <div class="mx-auto w-fit rounded-2xl border border-violet-100 bg-white p-3 shadow-sm">
                    <img src="{{ route('my-bookings.qr', $booking->booking_code) }}" alt="Mã QR check-in" class="w-52 h-52">
                </div>
                <p class="mt-3 text-xs text-violet-700">Mã được tạo riêng trong hệ thống GoSport.</p>
            </div>
        @elseif($booking->status === 'confirmed' && $booking->payment_status !== 'paid')
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-center">
                <h3 class="font-bold text-amber-900 text-sm">Mã check-in sẽ hiển thị sau khi thanh toán đủ</h3>
                <p class="mt-1 text-xs text-amber-800">Còn phải thanh toán {{ number_format($remainingAmount, 0, ',', '.') }} đ để nhận mã QR và check-in.</p>
            </div>
        @endif

        @if($paymentTransaction)
            <div class="my-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-center">
                <h3 class="font-bold text-emerald-900">Thanh toán bằng VietQR</h3>
                <p class="mt-1 text-xs text-emerald-800">Chuyển đúng {{ number_format((float) $paymentTransaction->amount, 0, ',', '.') }} đ với nội dung <strong>{{ $paymentTransaction->gateway_response['transfer_content'] ?? $booking->booking_code }}</strong>. Đơn sẽ được xác nhận sau khi GoSport nhận và đối soát khoản chuyển.</p>
                @if(!empty($paymentTransaction->gateway_response['qr_url']))
                    <img src="{{ $paymentTransaction->gateway_response['qr_url'] }}" alt="Mã thanh toán VietQR" class="mx-auto mt-4 w-56 rounded-xl bg-white p-2">
                @else
                    <p class="mt-3 text-xs text-amber-800">Vui lòng liên hệ GoSport để lấy thông tin tài khoản nhận chuyển khoản.</p>
                @endif
            </div>
        @endif

        <!-- Financial Summary -->
        <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-500">Hình thức thanh toán:</span>
                <span class="font-bold text-slate-800">{{ ['vnpay' => 'VNPay', 'wallet' => 'Ví GoSport', 'vietqr' => 'VietQR', 'cash' => 'Tiền mặt tại sân', 'pay_at_venue' => 'Thanh toán tại sân khi nhận sân'][$booking->payment_method] ?? 'Thanh toán tại sân khi nhận sân' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Trạng thái thanh toán:</span>
                <span class="font-bold {{ $booking->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">
                    {{ $booking->status === 'cancelled' && $refundedAmount > 0 ? 'Đã hoàn vào Ví GoSport' : ($booking->payment_status === 'paid' ? 'Đã thanh toán' : ($booking->payment_status === 'partially_paid' ? 'Đã thanh toán một phần' : 'Chưa thanh toán')) }}
                </span>
            </div>
            @if($booking->status === 'cancelled' && $refundedAmount > 0)
                <div class="flex justify-between text-xs"><span class="text-slate-500">Đã hoàn vào Ví GoSport:</span><strong class="text-emerald-600">{{ number_format($refundedAmount, 0, ',', '.') }} đ</strong></div>
            @endif
            <div class="flex justify-between"><span class="text-slate-500">Đã thanh toán:</span><strong class="text-emerald-700">{{ number_format($paidAmount, 0, ',', '.') }} đ</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">Còn phải thanh toán:</span><strong class="text-amber-700">{{ number_format($remainingAmount, 0, ',', '.') }} đ</strong></div>
            @if($booking->services->isNotEmpty())
                <div class="flex justify-between"><span class="text-slate-500">Tổng dịch vụ:</span><strong class="text-emerald-700">{{ number_format((float) $booking->services->sum('total_price'), 0, ',', '.') }} đ</strong></div>
            @endif
            @if((float) $booking->deposit_amount > 0)
                <div class="flex justify-between"><span class="text-slate-500">Mức cọc áp dụng:</span><strong>{{ number_format((float) $booking->deposit_percentage, 0) }}% ({{ number_format((float) $booking->deposit_amount, 0, ',', '.') }} đ)</strong></div>
            @endif
            @if($booking->invoice)
                <div class="flex justify-between text-emerald-700">
                    <span>Hóa đơn:</span>
                    <a href="{{ route('my-bookings.invoice', $booking->booking_code) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-bold text-blue-700 hover:underline">
                        <span>{{ $booking->invoice->invoice_code }}</span>
                        <span class="material-symbols-outlined text-sm">open_in_new</span>
                    </a>
                </div>
                <a href="{{ route('my-bookings.invoice', $booking->booking_code) }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                    <span class="material-symbols-outlined text-base">receipt_long</span>
                    Xem / in biên nhận điện tử
                </a>
            @endif
            @if($remainingAmount > 0 && ! $holdExpired && ! in_array($booking->status, ['cancelled', 'expired'], true) && (!$pendingGateway || in_array($pendingGateway, ['vnpay', 'vietqr'], true)))
                @if($pendingGateway === 'vietqr')
                    <p class="pt-3 text-xs text-amber-700">Chuyển sang VNPay sẽ hủy hiệu lực giao dịch VietQR đang chờ. Nếu bạn đã chuyển khoản, vui lòng chờ đối soát và không thanh toán lại.</p>
                @endif
                @if($paymentGateways['vnpay'] ?? true)
                <form id="booking-vnpay-form" method="POST" action="{{ route('my-bookings.vnpay', $booking->booking_code) }}" class="pt-3">
                    @csrf
                    @php
                        $vnpayAmount = $pendingGateway === 'vnpay' && $pendingPaymentAmount ? $pendingPaymentAmount : $remainingAmount;
                        $vnpayLabel = $pendingGateway === 'vietqr'
                            ? 'Chuyển sang thanh toán VNPay'
                            : ($pendingPaymentPhase === 'deposit'
                                ? 'Thanh toán khoản cọc qua VNPay'
                                : ($paidAmount > 0 ? 'Thanh toán số dư qua VNPay' : 'Thanh toán qua VNPay'));
                    @endphp
                    <button class="w-full rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white hover:bg-blue-700">{{ $vnpayLabel }} · {{ number_format($vnpayAmount, 0, ',', '.') }} đ</button>
                </form>
                @endif
            @endif
            <div class="pt-2 border-t border-slate-200 flex justify-between text-sm">
                <strong class="text-slate-900">Tổng thanh toán:</strong>
                <strong class="text-blue-600 font-headline text-lg">{{ number_format($booking->final_amount, 0, ',', '.') }} đ</strong>
            </div>
            @if((float) $booking->discount_amount > 0)
                <div class="flex justify-between text-sm text-emerald-600">
                    <span>Giảm giá / ưu đãi:</span>
                    <strong>-{{ number_format((float) $booking->discount_amount, 0, ',', '.') }} đ</strong>
                </div>
                <div class="flex justify-between text-xs text-slate-500">
                    <span>Giá trước giảm:</span>
                    <span>{{ number_format((float) $booking->total_amount, 0, ',', '.') }} đ</span>
                </div>
            @endif
        </div>

        @if($booking->notes)
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
                <span class="font-bold">Ghi chú của bạn:</span> {{ $booking->notes }}
            </div>
        @endif

        @if($booking->status === 'completed')
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6">
                <h3 class="font-bold text-amber-900">Đánh giá trải nghiệm sân</h3>
                @if($booking->review)
                    <p class="mt-2 text-sm text-amber-800">Bạn đã đánh giá {{ $booking->review->rating }}/5 sao. Đánh giá đang {{ $booking->review->is_approved ? 'được hiển thị' : ($booking->review->hidden_at ? 'được ẩn' : 'chờ duyệt') }}.</p>
                @else
                    <form method="POST" action="{{ route('my-bookings.review', $booking->booking_code) }}" class="mt-4 space-y-3" novalidate>
                        @csrf
                        <div><label class="mb-1 block text-xs font-bold text-amber-900">Chọn số sao</label><div class="flex items-center gap-1" role="radiogroup" aria-label="Đánh giá số sao">@for($star = 1; $star <= 5; $star++)<input type="radio" id="rating-{{ $star }}" name="rating" value="{{ $star }}" class="rating-choice sr-only"><label for="rating-{{ $star }}" class="rating-star cursor-pointer text-3xl text-slate-300 transition hover:text-amber-400" title="{{ $star }} sao">★</label>@endfor</div><p class="mt-1 text-[11px] text-amber-700">Bấm từ trái sang phải: 1 đến 5 sao</p>@error('rating')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror</div>
                        <textarea name="comment" rows="3" placeholder="Chia sẻ trải nghiệm của bạn..." class="w-full rounded-xl border-amber-200 bg-white text-sm"></textarea>
                        @error('comment')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        <button class="rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-bold text-white hover:bg-amber-600">Gửi đánh giá</button>
                    </form>
                @endif
            </div>
        @endif

        @if($booking->refunds->isNotEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <h3 class="font-bold">Hoàn tiền theo chính sách</h3>
                @foreach($booking->refunds as $refund)
                    <div class="mt-2 text-xs">
                        <p>
                            {{ number_format($refund->amount, 0, ',', '.') }} đ —
                            {{ ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt, chờ xử lý', 'rejected' => 'Từ chối', 'processed' => 'Đã hoàn'][strtolower($refund->status)] ?? $refund->status }}
                        </p>
                        @if($refund->status === 'rejected' && $refund->rejection_reason)
                            <p class="mt-1 text-rose-700">Lý do từ chối: {{ $refund->rejection_reason }}</p>
                        @elseif($refund->status === 'processed' && $refund->processed_at)
                            <p class="mt-1 text-emerald-700">Đã cộng vào Ví GoSport lúc {{ $refund->processed_at->format('H:i d/m/Y') }}.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Status History -->
        @if($booking->statusHistories->isNotEmpty())
            <div class="pt-4 border-t border-slate-100">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Lịch sử trạng thái đơn:</h4>
                <div class="max-h-64 space-y-1.5 overflow-y-auto overscroll-contain pr-2">
                    @foreach($booking->statusHistories->sortByDesc('created_at') as $h)
                        <div class="text-xs text-slate-600 flex items-center justify-between p-2 rounded-lg bg-slate-50">
                            <span>
                                <strong>{{ $h->new_status === 'confirmed' ? 'Xác nhận đơn' : ($h->new_status === 'cancelled' ? 'Hủy đơn' : $h->new_status) }}</strong>
                                @if($h->reason) — {{ $h->reason }} @endif
                            </span>
                            <span class="text-[11px] text-slate-400">{{ $h->created_at->format('H:i d/m/Y') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mt-8 flex flex-wrap justify-between items-center gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('my-bookings') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                &larr; Về danh sách đơn
            </a>

            @php
                $isUnpaidHold = $booking->status === 'pending_payment' && $paidAmount <= 0;
                $cancellationMessage = $paidAmount <= 0 && $cancellationPolicy['can_cancel']
                    ? 'Đơn chưa thanh toán. Không có khoản tiền cần hoàn.'
                    : $cancellationPolicy['message'];
            @endphp
            <div class="flex items-center gap-2">
                @if(! $holdExpired && in_array($booking->status, ['pending_payment', 'confirmed'], true))
                    <div class="mr-2 rounded-xl border px-4 py-2 text-xs {{ $cancellationPolicy['refund_eligible'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($cancellationPolicy['can_cancel'] ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-rose-200 bg-rose-50 text-rose-800') }}">
                        <strong class="block">{{ $isUnpaidHold ? 'Bỏ giữ chỗ' : 'Điều kiện hủy và hoàn tiền' }}</strong>
                        <span>{{ $cancellationMessage }}</span>
                    </div>
                @endif

                @if(! $holdExpired && $cancellationPolicy['can_cancel'] && in_array($booking->status, ['pending_payment', 'confirmed'], true))
                    <button type="button" onclick="openCancelPolicyModal()" class="px-5 py-2.5 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-bold rounded-xl border border-rose-200 transition">
                        {{ $isUnpaidHold ? 'Bỏ giữ chỗ' : 'Hủy đơn đặt sân' }}
                    </button>
                @endif

                <button type="button" onclick="window.print()" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base">print</span>
                    <span>In Phiếu Đặt Sân</span>
                </button>
            </div>
        </div>

    </div>
</div>

<div id="cancel-policy-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="cancel-policy-title">
    <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="cancel-policy-title" class="text-lg font-extrabold text-slate-900">Xác nhận hủy đơn</h2>
                <p class="mt-1 text-xs text-slate-500">Mã đơn: <strong class="font-mono text-slate-800">{{ $booking->booking_code }}</strong></p>
            </div>
            <button type="button" onclick="closeCancelPolicyModal()" class="text-slate-400 hover:text-slate-700" aria-label="Đóng">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div class="mt-5 rounded-xl border {{ $cancellationPolicy['refund_eligible'] ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : ($cancellationPolicy['can_cancel'] ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-rose-200 bg-rose-50 text-rose-900') }} p-4 text-sm">
            <p class="font-bold">Chính sách hủy và hoàn tiền</p>
            <p class="mt-1">{{ $cancellationPolicy['message'] }}</p>
            @if(!empty($cancellationPolicy['rules']))
                <div class="mt-3 border-t border-current/10 pt-3">
                    <p class="text-xs font-bold">Các mốc của cụm sân:</p>
                    <ul class="mt-1 space-y-1 text-xs">
                        @foreach($cancellationPolicy['rules'] as $rule)
                            <li>Hủy trước {{ $rule['min_hours_before_start'] }} giờ: hoàn {{ number_format((float) $rule['refund_percentage'], 0) }}%.</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if($cancellationPolicy['refund_eligible'])
                <p class="mt-2 font-bold">Dự kiến hoàn: {{ number_format($estimatedRefund, 0, ',', '.') }} đ ({{ number_format((float) $cancellationPolicy['refund_percentage'], 0) }}% số tiền đã thanh toán).</p>
            @elseif($cancellationPolicy['can_cancel'])
                <p class="mt-2 font-bold">Dự kiến hoàn: 0 đ.</p>
            @endif
        </div>

        <p class="mt-4 text-sm text-slate-600">Sau khi xác nhận, đơn sẽ chuyển sang trạng thái đã hủy và khung giờ được trả lại. Nếu đủ điều kiện, yêu cầu hoàn tiền sẽ được gửi đến quản trị viên để duyệt và xử lý.</p>

        <form method="POST" action="{{ route('my-bookings.cancel', $booking->booking_code) }}" class="mt-6 flex justify-end gap-2">
            @csrf
            <input type="hidden" name="reason" value="Khách hàng chủ động yêu cầu hủy trên website">
            <button type="button" onclick="closeCancelPolicyModal()" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50">Quay lại</button>
            <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-rose-700">Xác nhận hủy đơn</button>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .rating-choice:checked + .rating-star { color: #f59e0b; }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const notice = document.getElementById('booking-hold-notice');
        const countdown = document.getElementById('booking-hold-countdown');
        if (!notice || !countdown) return;

        const expiresAt = Number(notice.dataset.holdExpiresAt);
        let timer = null;
        const updateCountdown = () => {
            const secondsLeft = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
            const minutes = String(Math.floor(secondsLeft / 60)).padStart(2, '0');
            const seconds = String(secondsLeft % 60).padStart(2, '0');
            countdown.textContent = `${minutes}:${seconds}`;

            if (secondsLeft === 0) {
                notice.classList.remove('border-amber-200', 'bg-amber-50', 'text-amber-900');
                notice.classList.add('border-slate-200', 'bg-slate-50', 'text-slate-700');
                notice.textContent = 'Đã hết 3 phút giữ sân mà chưa thanh toán. Khung giờ đã được mở lại để khách khác đặt.';
                document.getElementById('booking-vnpay-form')?.remove();

                const status = document.getElementById('booking-hold-status');
                if (status) {
                    status.textContent = 'HẾT HẠN THANH TOÁN';
                    status.classList.remove('bg-amber-100', 'text-amber-800');
                    status.classList.add('bg-slate-200', 'text-slate-700');
                }

                window.clearInterval(timer);
                return;
            }
        };

        updateCountdown();
        if (expiresAt > Date.now()) timer = window.setInterval(updateCountdown, 1000);
    });

    function openCancelPolicyModal() {
        const modal = document.getElementById('cancel-policy-modal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeCancelPolicyModal() {
        const modal = document.getElementById('cancel-policy-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    document.getElementById('cancel-policy-modal')?.addEventListener('click', (event) => {
        if (event.target.id === 'cancel-policy-modal') closeCancelPolicyModal();
    });
</script>
@endpush
