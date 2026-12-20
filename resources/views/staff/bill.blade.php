@extends('layouts.staff')
@section('title', 'Hóa đơn tại quầy')
@section('content')
@php
    $total = $orders->sum('final_amount');
    $paid = $orders->sum(fn ($order) => $order->paymentTransactions->where('status', 'succeeded')->sum('amount'));
    $due = $orders->sum(fn ($order) => max(0, $order->final_amount - $order->paymentTransactions->where('status', 'succeeded')->sum('amount')));
    $money = fn ($value) => number_format($value, 0, ',', '.').' đ';
@endphp
<main class="mx-auto max-w-3xl space-y-5 rounded-xl bg-white p-5">
    <a href="{{ route('staff.dashboard') }}" class="text-blue-700 print:hidden">Quay lại quầy</a>
    <h1 class="text-xl font-bold">Hóa đơn tại quầy · {{ $booking->booking_code }}</h1>
    <p>{{ $booking->venue->name }} · {{ $booking->booking_date->format('d/m/Y') }} · {{ $booking->customer_name ?? $booking->user?->name }}</p>
    @if($booking->status === 'confirmed' && $booking->payment_status === 'paid' && auth()->user()->hasStaffPermission('check_in'))
        <form method="POST" action="{{ route('staff.check-in') }}" class="print:hidden" onsubmit="return confirm('Xác nhận khách đã vào sân cho đơn {{ $booking->booking_code }}?')">
            @csrf
            <input type="hidden" name="ticket_code" value="{{ $booking->booking_code }}">
            <button class="rounded bg-emerald-600 px-4 py-2 text-white">Duyệt check-in</button>
        </form>
    @endif
    @foreach($orders as $order)
        <section class="space-y-2 border-b pb-4">
            <h2 class="font-bold">{{ $order->parent_booking_id ? 'Gia hạn' : 'Đặt sân' }} · {{ $order->booking_code }}</h2>
            @if($order->creator)<p>{{ $order->parent_booking_id ? 'Gia hạn tại quầy' : 'Tại quầy' }} · Người ghi đơn: {{ $order->creator->name }}</p>@endif
            @foreach($order->items as $item)
                <p>{{ $item->court?->name }} · {{ \App\Support\CourtTime::display($item->start_time) }}–{{ \App\Support\CourtTime::display($item->end_time) }} · {{ $money($item->amount) }}</p>
            @endforeach
            @foreach($order->services as $item)
                <p>{{ $item->product_name }} × {{ $item->quantity }} · {{ $money($item->total_price) }}
                @if($item->operator) · {{ $item->operator->name }} @endif</p>
            @endforeach
            @if($order->discount_amount > 0)<p>Giảm giá: {{ $money($order->discount_amount) }}</p>@endif
            @foreach($order->paymentTransactions->where('status', 'succeeded') as $payment)
                <p>Đã thu {{ $money($payment->amount) }} · {{ $payment->gateway }} · {{ $payment->transaction_code }} @if($payment->cashier) · {{ $payment->cashier->name }} @endif</p>
            @endforeach
            @if($order->invoice)<p>Biên nhận {{ $order->invoice->invoice_code }}</p>@endif
            @if(auth()->user()->hasStaffPermission('payment') && !in_array($order->status, ['cancelled','expired']) && $order->outstandingAmount() > 0)
                <form method="post" action="{{ route('staff.record-payment', $order) }}" class="flex flex-wrap gap-2 print:hidden">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ (string) Illuminate\Support\Str::uuid() }}">
                    <label>Số tiền thu <input class="border" type="number" name="amount" min="1" max="{{ $order->outstandingAmount() }}" required></label>
                    <select name="method" aria-label="Phương thức thu"><option value="cash">Tiền mặt</option><option value="transfer">Chuyển khoản</option></select>
                    <button class="rounded border px-3">Ghi khoản thu</button>
                </form>
            @endif
        </section>
    @endforeach
    @if(auth()->user()->hasStaffPermission('walk_in') && $booking->status === 'checked_in')
        @if($products->isNotEmpty())
            <form method="post" action="{{ route('staff.bookings.services', $booking) }}" class="flex flex-wrap gap-2 print:hidden">
                @csrf
                <input type="hidden" name="request_id" value="{{ (string) Illuminate\Support\Str::uuid() }}">
                <label>Dịch vụ <select name="product_id" required>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} · {{ $money($product->selling_price) }} · còn {{ $product->stock_quantity }}</option>@endforeach</select></label>
                <label>Số lượng <input class="w-16 border" name="quantity" type="number" min="1" max="20" value="1" required></label>
                <button class="rounded border px-3">Thêm dịch vụ</button>
            </form>
        @else <p>Hiện không có dịch vụ còn hàng.</p> @endif
    @endif
    <dl><dt>Tổng cộng</dt><dd>{{ $money($total) }}</dd><dt>Đã thu</dt><dd>{{ $money($paid) }}</dd><dt>Còn phải thu</dt><dd data-balance="{{ $due }}">{{ $money($due) }}</dd></dl>
    @if(auth()->user()->hasStaffPermission('payment') && ($booking->status === 'checked_in' || ($booking->status === 'completed' && $due > 0)))
        <form method="post" action="{{ route('staff.bookings.checkout', $booking) }}" class="space-x-2 print:hidden">
            @csrf
            <input type="hidden" name="amount" value="{{ $due }}">
            <select name="method" aria-label="Phương thức chốt"><option value="cash">Tiền mặt</option><option value="transfer">Chuyển khoản</option></select>
            <button class="rounded bg-blue-700 px-4 py-2 text-white">Thu {{ $money($due) }} và chốt hóa đơn</button>
        </form>
    @endif
    @if($booking->status === 'checked_in' && $due <= 0 && auth()->user()->hasStaffPermission('check_in'))
        <form method="POST" action="{{ route('staff.bookings.complete', $booking) }}" class="print:hidden" onsubmit="return confirm('Hoàn tất đơn {{ $booking->booking_code }}? Sau đó khách hàng có thể gửi đánh giá.')">
            @csrf
            <button class="rounded bg-blue-700 px-4 py-2 text-white">Hoàn tất đơn</button>
        </form>
    @endif
    @if($booking->status === 'completed' && $due == 0)
        <button type="button" class="rounded border px-3 py-2 print:hidden" onclick="window.print()">In hóa đơn đã chốt</button>
    @elseif($paid > 0)
        <button type="button" class="rounded border px-3 py-2 print:hidden" onclick="window.print()">In phiếu thu</button>
    @endif
</main>
@endsection
