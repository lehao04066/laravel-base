@extends('layouts.admin')

@section('title', 'Chi Tiết Đơn Đặt Sân: ' . $booking->booking_code . ' - GoSport Admin')
@section('page_title', 'Chi Tiết Đơn: ' . $booking->booking_code)

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Top Action Ribbon -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.bookings.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-800 transition">
            <span class="material-symbols-outlined text-lg">arrow_back</span>
            <span>Quay lại danh sách đơn đặt</span>
        </a>

        @if(in_array($booking->status, ['pending_payment', 'confirmed'], true))
            <button type="button" onclick="document.getElementById('cancel-modal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-xs font-bold transition">
                <span class="material-symbols-outlined text-base">cancel</span>
                <span>Hủy Đơn Đặt Này</span>
            </button>
        @endif
        @if($booking->payment_status !== 'paid' && in_array($booking->payment_method, ['vietqr', 'cash'], true) && $booking->status !== 'cancelled')
            <form method="POST" action="{{ route('admin.bookings.confirm-payment', $booking->id) }}" onsubmit="return confirm('Xác nhận đã nhận khoản thanh toán đang chờ? Nếu không còn khoản chờ, hệ thống sẽ ghi nhận số dư còn lại đã thu tại quầy.')">
                @csrf
                <button class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">Xác nhận khoản đã nhận</button>
            </form>
        @endif
        @if($booking->status === 'confirmed' && $booking->payment_status === 'paid')
            <form method="POST" action="{{ route('admin.bookings.check-in', $booking->id) }}" onsubmit="return confirm('Xác nhận khách đã vào sân cho đơn {{ $booking->booking_code }}?')">
                @csrf
                <button class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                    <span class="material-symbols-outlined text-base">how_to_reg</span>
                    Duyệt check-in
                </button>
            </form>
        @endif
        @if($booking->status === 'checked_in' && $outstanding <= 0)
            <form method="POST" action="{{ route('admin.bookings.complete', $booking->id) }}" onsubmit="return confirm('Xác nhận hoàn tất đơn {{ $booking->booking_code }}? Sau đó khách hàng có thể gửi đánh giá.')">
                @csrf
                <button class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700">
                    <span class="material-symbols-outlined text-base">task_alt</span>
                    Hoàn tất đơn
                </button>
            </form>
        @endif
    </div>

    <!-- Thao tác của QTV sân: ghi chú, đổi lịch, thu tiền, không đến -->
    <div class="grid gap-4 md:grid-cols-2">
        <form method="POST" action="{{ route('admin.bookings.note', $booking->id) }}" class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <p class="text-sm font-bold text-slate-800">Ghi chú nội bộ</p>
            <textarea name="admin_note" rows="2" class="w-full rounded-xl border-slate-200 text-sm" placeholder="Ghi chú cho đơn...">{{ $booking->admin_note }}</textarea>
            <button class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white">Lưu ghi chú</button>
        </form>

        @if($booking->status !== 'cancelled' && $outstanding > 0)
            <form method="POST" action="{{ route('admin.bookings.record-payment', $booking->id) }}" class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <p class="text-sm font-bold text-slate-800">Thu tiền tại sân · Còn nợ <span class="text-rose-600">{{ number_format($outstanding, 0, ',', '.') }} đ</span></p>
                <div class="flex gap-2">
                    <input type="number" name="amount" min="1" max="{{ (int) $outstanding }}" value="{{ (int) $outstanding }}" class="w-full rounded-xl border-slate-200 text-sm">
                    <select name="method" class="rounded-xl border-slate-200 text-sm">
                        <option value="cash">Tiền mặt</option>
                        <option value="transfer">Chuyển khoản</option>
                    </select>
                </div>
                <button class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white">Ghi nhận khoản thu</button>
            </form>
        @endif

        @if(in_array($booking->status, ['pending_payment', 'confirmed'], true) && $booking->items->count() === 1)
            <form method="POST" action="{{ route('admin.bookings.reschedule', $booking->id) }}" class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <p class="text-sm font-bold text-slate-800">Đổi lịch (giữ nguyên thời lượng)</p>
                <p class="text-xs text-slate-500">Tiền sân được tính lại theo khung giờ mới. Số tiền đã thu được trừ vào số còn phải trả.</p>
                <div class="grid grid-cols-3 gap-2">
                    <select name="court_id" class="rounded-xl border-slate-200 text-sm">
                        @foreach($courts as $court)
                            <option value="{{ $court->id }}" @selected($court->id === $booking->items->first()->court_id)>{{ $court->name }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="booking_date" value="{{ $booking->booking_date->toDateString() }}" class="rounded-xl border-slate-200 text-sm">
                    <input type="time" name="start_time" step="1800" value="{{ substr($booking->items->first()->start_time, 0, 5) }}" class="rounded-xl border-slate-200 text-sm">
                </div>
                <input type="text" name="admin_note" placeholder="Lý do đổi (gửi kèm cho khách)" class="w-full rounded-xl border-slate-200 text-sm">
                <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Đổi lịch & báo khách</button>
            </form>
        @endif

        @if($booking->status === 'confirmed')
            <form method="POST" action="{{ route('admin.bookings.no-show', $booking->id) }}" onsubmit="return confirm('Xác nhận khách không đến?')" class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <p class="text-sm font-bold text-slate-800">Khách không đến</p>
                <p class="text-xs text-slate-500">Chỉ dùng sau giờ bắt đầu. Sẽ được ghi vào lịch sử khách hàng.</p>
                <button class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white">Đánh dấu không đến</button>
            </form>
        @endif
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
        <!-- Header Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-100 gap-4">
            <div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Mã Đơn Đặt Sân</span>
                <h1 class="text-2xl font-black text-slate-900 font-mono mt-1">{{ $booking->booking_code }}</h1>
                <p class="text-xs text-slate-400 mt-0.5">Tạo lúc: {{ $booking->created_at->format('H:i, d/m/Y') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($booking->status === 'confirmed' && $booking->payment_status === 'paid')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Đã xác nhận
                    </span>
                @elseif($booking->status === 'confirmed')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-50 text-amber-700 text-xs font-bold border border-amber-200">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span> Chưa xác nhận
                    </span>
                @elseif($booking->status === 'checked_in')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-violet-50 text-violet-700 text-xs font-bold border border-violet-200">
                        <span class="w-2 h-2 rounded-full bg-violet-500"></span> Đã vào sân
                    </span>
                @elseif($booking->status === 'cancelled')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-50 text-rose-700 text-xs font-bold border border-rose-200">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span> Đã hủy
                    </span>
                @else
                    <span class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 text-xs font-bold">
                        {{ ['no_show' => 'Khách không đến', 'completed' => 'Hoàn thành', 'pending_payment' => 'Chờ thanh toán', 'expired' => 'Hết hạn'][$booking->status] ?? $booking->status }}
                    </span>
                @endif

                <span class="px-3 py-1.5 rounded-full bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                    {{ ['wallet' => 'Ví GoSport', 'vietqr' => 'VietQR', 'cash' => 'Tiền mặt', 'vnpay' => 'VNPay', 'pay_at_venue' => 'Thanh toán tại sân'][$booking->payment_method] ?? $booking->payment_method }}
                </span>
                <span class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">
                    {{ $booking->status === 'cancelled' ? 'Đã hủy' : ($booking->payment_status === 'paid' ? 'Đã thanh toán đủ' : ($booking->payment_status === 'partially_paid' ? 'Đã thanh toán một phần' : 'Chưa thanh toán')) }}
                </span>
            </div>
        </div>

        <!-- 2 Column Client & Venue Info -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                <h3 class="text-xs font-bold uppercase text-slate-500 tracking-wider flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-blue-600">person</span>
                    <span>Thông Tin Khách Hàng</span>
                </h3>
                <div class="text-sm font-bold text-slate-900">{{ $booking->customer_name ?? $booking->user?->name ?? 'N/A' }}</div>
                <div class="text-xs text-slate-600">Số điện thoại: <span class="font-semibold">{{ $booking->customer_phone ?? $booking->user?->phone ?? 'N/A' }}</span></div>
                <div class="text-xs text-slate-600">Email: <span class="font-semibold">{{ $booking->user->email ?? 'N/A' }}</span></div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                <h3 class="text-xs font-bold uppercase text-slate-500 tracking-wider flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-blue-600">stadium</span>
                    <span>Thông Tin Cụm Sân</span>
                </h3>
                <div class="text-sm font-bold text-slate-900">{{ $booking->venue->name ?? 'N/A' }}</div>
                <div class="text-xs text-slate-600">Địa chỉ: <span class="font-semibold">{{ $booking->venue->address ?? 'N/A' }}, {{ $booking->venue->district ?? '' }}</span></div>
                <div class="text-xs text-slate-600">Hotline: <span class="font-semibold">{{ $booking->venue->phone ?? 'N/A' }}</span></div>
            </div>
        </div>

        <!-- Court Items Table -->
        <div>
            <h3 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-lg text-blue-600">calendar_month</span>
                <span>Chi Tiết Khung Giờ Sân Đặt (Ngày: {{ $booking->booking_date->format('d/m/Y') }})</span>
            </h3>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Sân Con</th>
                            <th class="px-4 py-3">Giờ Bắt Đầu</th>
                            <th class="px-4 py-3">Giờ Kết Thúc</th>
                            <th class="px-4 py-3">Thời Lượng</th>
                            <th class="px-4 py-3">Đơn Giá / Giờ</th>
                            <th class="px-4 py-3 text-right">Thành Tiền</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @foreach($booking->items as $item)
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-900">
                                    {{ $item->court->name ?? 'Sân' }}
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-slate-800">
                                    {{ \App\Support\CourtTime::display($item->start_time) }}
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-slate-800">
                                    {{ \App\Support\CourtTime::display($item->end_time) }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    {{ $item->duration_minutes }} phút
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    {{ number_format($item->hourly_rate, 0, ',', '.') }} đ
                                </td>
                                <td class="px-4 py-3 text-xs font-bold text-slate-900 text-right">
                                    {{ number_format($item->amount, 0, ',', '.') }} đ
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-right text-xs uppercase tracking-wider">Tổng Cộng Cần Thanh Toán (Tại Sân):</td>
                            <td class="px-4 py-3 text-right text-base text-blue-600">{{ number_format($booking->final_amount, 0, ',', '.') }} đ</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        @if($booking->services->isNotEmpty())
            <div>
                <h3 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg text-blue-600">shopping_bag</span>
                    <span>Dịch Vụ Đi Kèm</span>
                </h3>

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50 text-[11px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3">Dịch vụ</th>
                                <th class="px-4 py-3">Số lượng</th>
                                <th class="px-4 py-3 text-right">Đơn giá</th>
                                <th class="px-4 py-3 text-right">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @foreach($booking->services as $service)
                                <tr>
                                    <td class="px-4 py-3 font-bold text-slate-900">{{ $service->product_name }}</td>
                                    <td class="px-4 py-3">{{ $service->quantity }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($service->unit_price, 0, ',', '.') }} đ</td>
                                    <td class="px-4 py-3 font-bold text-slate-900 text-right">{{ number_format($service->total_price, 0, ',', '.') }} đ</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($booking->notes)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                <span class="font-bold">Ghi chú của khách:</span> {{ $booking->notes }}
            </div>
        @endif

        @if($booking->refunds->isNotEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
                <h3 class="text-sm font-bold">Yêu cầu hoàn tiền</h3>
                <p class="mt-1 text-xs text-amber-800">Ví GoSport sẽ được cộng tự động khi đánh dấu đã hoàn; các phương thức khác cần hoàn thủ công trước khi xác nhận.</p>
                <div class="mt-3 space-y-3">
                    @foreach($booking->refunds as $refund)
                        <div class="rounded-lg border border-amber-200/80 bg-white/70 p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs">
                                    <strong>{{ number_format($refund->amount, 0, ',', '.') }} đ</strong> —
                                    {{ ['pending' => 'Chờ xử lý', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'processed' => 'Đã hoàn'][strtolower($refund->status)] ?? $refund->status }}
                                    <span class="text-amber-700">({{ $refund->reason }})</span>
                                </p>

                                @if($refund->status === 'pending')
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('admin.refunds.approve', $refund) }}" onsubmit="return confirm('Duyệt yêu cầu hoàn tiền này?')">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-[11px] font-bold text-white hover:bg-emerald-700">Duyệt hoàn</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.refunds.reject', $refund) }}" class="flex items-center gap-2" onsubmit="return this.reason.value.trim() !== '' || (alert('Vui lòng nhập lý do từ chối.'), false)">
                                            @csrf
                                            <input type="text" name="reason" required maxlength="255" placeholder="Lý do từ chối" class="w-44 rounded-lg border border-amber-200 bg-white px-2.5 py-2 text-[11px] text-slate-700 focus:border-rose-500 focus:outline-none">
                                            <button type="submit" class="rounded-lg bg-rose-600 px-3 py-2 text-[11px] font-bold text-white hover:bg-rose-700">Từ chối</button>
                                        </form>
                                    </div>
                                @elseif($refund->status === 'approved')
                                    <form method="POST" action="{{ route('admin.refunds.process', $refund) }}" onsubmit="return confirm('Xác nhận đã hoàn tiền cho khách?')">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-[11px] font-bold text-white hover:bg-blue-700">Đánh dấu đã hoàn</button>
                                    </form>
                                @endif
                            </div>
                            @if($refund->status === 'rejected' && $refund->rejection_reason)
                                <p class="mt-2 text-[11px] text-rose-700">Lý do từ chối: {{ $refund->rejection_reason }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Status History Timeline -->
        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-lg text-slate-500">history</span>
                <span>Lịch Sử Thay Đổi Trạng Thái Đơn</span>
            </h3>

            <div class="space-y-3">
                @forelse($booking->statusHistories->sortByDesc('created_at') as $h)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/60 text-xs flex items-center justify-between">
                        <div>
                            <span class="font-bold text-slate-800">
                                {{ $h->new_status === 'confirmed' ? 'Xác nhận đơn' : ($h->new_status === 'cancelled' ? 'Hủy đơn' : $h->new_status) }}
                            </span>
                            <span class="text-slate-400 mx-1">—</span>
                            <span class="text-slate-600">{{ $h->reason ?? 'Không có lý do' }}</span>
                            @if($h->user)
                                <span class="text-slate-400"> (bởi {{ $h->user->name }})</span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-400">
                            {{ $h->created_at->format('H:i d/m/Y') }}
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Chưa có lịch sử trạng thái.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Cancellation Modal -->
<div id="cancel-modal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-100">
        <h3 class="text-lg font-bold text-slate-900 mb-2">Xác Nhận Hủy Đơn Đặt Sân</h3>
        <p class="text-xs text-slate-500 mb-4 leading-relaxed">
            Khung giờ của đơn này sẽ ngay lập tức được giải phóng để khách hàng khác có thể đặt. Lịch sử hủy sẽ được lưu trữ đầy đủ.
        </p>

        <form method="POST" action="{{ route('admin.bookings.cancel', $booking->id) }}" class="space-y-4" novalidate>
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Lý do hủy đơn *</label>
                <textarea name="reason" rows="3" placeholder="Ví dụ: Khách gọi điện báo bận đột xuất..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-rose-600"></textarea>
                @error('reason')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('cancel-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    Đóng
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-500/20">
                    Xác Nhận Hủy Đơn
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
