@extends('layouts.main')

@section('title', 'Lịch định kỳ của tôi - GoSport')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('my-bookings') }}" class="text-xs font-bold text-blue-600 hover:underline">← Đơn đặt của tôi</a>
            <h1 class="mt-2 font-headline text-3xl font-extrabold text-slate-900">Lịch định kỳ của tôi</h1>
            <p class="mt-1 text-sm text-slate-500">Thanh toán từng buổi trong vòng {{ (int) config('booking.recurring_payment_window_days', 7) }} ngày trước ngày chơi. Sân chưa bị giữ khi bạn chỉ tạo lịch.</p>
        </div>
        <a href="{{ route('recurring-bookings.create') }}" class="rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white hover:bg-blue-700">Tạo lịch định kỳ</a>
    </div>

    @if(session('success'))<div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800">{{ session('error') }}</div>@endif

    <div class="space-y-5">
        @forelse($schedules as $schedule)
            @php($contract = $schedule['contract'])
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-slate-900">{{ $contract->venue->name }} · {{ $contract->court?->name ?? 'Chưa chọn sân' }}</h2>
                            <p class="mt-1 text-xs text-slate-500">{{ $contract->frequency === 'monthly' ? 'Ngày '.$contract->day_of_month.' hàng tháng' : ['Chủ nhật','Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7'][$contract->day_of_week] }} · {{ substr($contract->start_time, 0, 5) }}–{{ substr($contract->end_time, 0, 5) }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $contract->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $contract->status === 'active' ? 'Đang hoạt động' : 'Đã kết thúc' }}</span>
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($schedule['sessions'] as $session)
                        @php($booking = $session['booking'])
                        <div class="grid gap-4 p-5 lg:grid-cols-[1fr_2fr] lg:items-center">
                            <div>
                                <p class="font-bold text-slate-900">{{ $session['date']->locale('vi')->translatedFormat('l, d/m/Y') }}</p>
                                <p class="mt-1 text-xs text-slate-500">Giảm tự động {{ rtrim(rtrim(number_format((float) config('booking.recurring_discount_percentage', 5), 2), '0'), '.') }}% trên giá sân ngày đó.</p>
                                @if($booking && ! in_array($booking->status, ['cancelled', 'expired'], true))
                                    <a class="mt-2 inline-block text-xs font-bold text-blue-600 hover:underline" href="{{ route('my-bookings.show', $booking->booking_code) }}">Đơn {{ $booking->booking_code }} · {{ $booking->payment_status === 'paid' ? 'Đã thanh toán' : ($booking->status === 'pending_payment' ? 'Chờ thanh toán' : 'Đã tạo đơn') }}</a>
                                @endif
                            </div>
                            @if($contract->status === 'active' && $contract->court_id && (! $booking || in_array($booking->status, ['cancelled', 'expired'], true)) && $session['date']->lte(today()->addDays((int) config('booking.recurring_payment_window_days', 7))))
                                <form method="POST" action="{{ route('my-recurring-bookings.sessions.store', $contract) }}" class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
                                    @csrf
                                    <input type="hidden" name="date" value="{{ $session['date']->toDateString() }}">
                                    <div>
                                        <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">Hình thức trả</label>
                                        <select name="payment_mode" class="h-10 w-full rounded-lg border-slate-200 text-sm">
                                            <option value="deposit">Đặt cọc {{ rtrim(rtrim(number_format((float) config('booking.deposit_percentage', 30), 2), '0'), '.') }}%</option>
                                            <option value="full">Thanh toán toàn bộ</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">Thanh toán bằng</label>
                                        <select name="payment_method" class="h-10 w-full rounded-lg border-slate-200 text-sm">
                                            <option value="wallet">Ví GoSport</option>
                                            @if($paymentGateways['vnpay'])<option value="vnpay">VNPay</option>@endif
                                        </select>
                                    </div>
                                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700 sm:col-span-2">Chọn buổi và thanh toán</button>
                                </form>
                            @elseif(! $contract->court_id)
                                <p class="text-xs text-amber-700">Lịch này chưa gán sân con. Vui lòng liên hệ quản trị sân để cập nhật.</p>
                            @elseif($contract->status === 'active' && (! $booking || in_array($booking->status, ['cancelled', 'expired'], true)))
                                <p class="text-xs text-slate-500">Bạn có thể bắt đầu thanh toán từ {{ $session['date']->copy()->subDays((int) config('booking.recurring_payment_window_days', 7))->format('d/m/Y') }}.</p>
                            @elseif($booking)
                                <div class="rounded-xl bg-slate-50 p-4 text-xs text-slate-600">Buổi này đã có đơn. Mở chi tiết để thanh toán số dư hoặc xem trạng thái.</div>
                            @else
                                <p class="text-xs text-slate-500">Lịch đã kết thúc.</p>
                            @endif
                        </div>
                    @empty
                        <p class="p-5 text-sm text-slate-500">Không còn buổi nào sắp tới trong lịch này.</p>
                    @endforelse
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="font-bold text-slate-800">Bạn chưa có lịch định kỳ nào</p>
                <a href="{{ route('recurring-bookings.create') }}" class="mt-4 inline-flex rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white">Tạo lịch định kỳ</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
