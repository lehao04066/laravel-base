<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biên nhận {{ $booking->invoice->invoice_code }} - GoSport</title>
    <style>
        :root { color-scheme: light; font-family: Arial, Helvetica, sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: #0f172a; }
        .page { max-width: 820px; margin: 32px auto; padding: 32px; background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; box-shadow: 0 12px 30px rgb(15 23 42 / 8%); }
        .toolbar { display: flex; justify-content: flex-end; gap: 10px; max-width: 820px; margin: 20px auto 0; }
        .button { border: 0; border-radius: 8px; padding: 10px 16px; background: #2563eb; color: #fff; font-weight: 700; cursor: pointer; }
        .button.secondary { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
        .header { display: flex; justify-content: space-between; gap: 20px; padding-bottom: 22px; border-bottom: 2px solid #0f766e; }
        .brand { color: #0f766e; font-size: 26px; font-weight: 800; }
        .muted { color: #64748b; font-size: 12px; line-height: 1.6; }
        h1 { margin: 4px 0 8px; font-size: 24px; }
        h2 { margin: 26px 0 10px; font-size: 15px; }
        .meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 24px; margin-top: 22px; }
        .meta strong, .info strong { display: block; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
        th, td { padding: 11px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { color: #475569; background: #f8fafc; font-size: 11px; text-transform: uppercase; }
        .right { text-align: right; }
        .summary { width: 310px; margin: 20px 0 0 auto; font-size: 13px; }
        .summary div { display: flex; justify-content: space-between; gap: 18px; padding: 6px 0; }
        .summary .total { margin-top: 6px; padding-top: 12px; border-top: 2px solid #0f766e; color: #0f766e; font-size: 17px; font-weight: 800; }
        .paid { color: #047857; font-weight: 700; }
        .note { margin-top: 28px; padding: 12px 14px; border-radius: 10px; background: #ecfdf5; color: #065f46; font-size: 12px; }
        @media (max-width: 640px) { .page { margin: 0; padding: 20px; border-radius: 0; } .header { display: block; } .meta { grid-template-columns: 1fr; } .summary { width: 100%; } .toolbar { padding: 12px 20px; margin: 0; } }
        @media print { body { background: #fff; } .toolbar { display: none; } .page { margin: 0; max-width: none; border: 0; box-shadow: none; border-radius: 0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="button secondary" onclick="window.close()">Đóng</button>
        <button class="button" onclick="window.print()">In / lưu PDF</button>
    </div>

    <main class="page">
        <header class="header">
            <div>
                <div class="brand">GoSport</div>
                <div class="muted">Nền tảng đặt sân thể thao</div>
            </div>
            <div class="right">
                <h1>BIÊN NHẬN ĐIỆN TỬ</h1>
                <div class="muted">Mã hóa đơn: <strong>{{ $booking->invoice->invoice_code }}</strong></div>
                <div class="muted">Ngày phát hành: {{ $booking->invoice->created_at->format('H:i d/m/Y') }}</div>
            </div>
        </header>

        <section class="meta info">
            <div><span class="muted">Khách hàng</span><strong>{{ $booking->invoice->customer_name ?: 'Khách hàng' }}</strong></div>
            <div><span class="muted">Số điện thoại</span><strong>{{ $booking->invoice->customer_phone ?: '—' }}</strong></div>
            <div><span class="muted">Mã đơn đặt sân</span><strong>{{ $booking->booking_code }}</strong></div>
            <div><span class="muted">Phương thức thanh toán</span><strong>{{ ['vnpay' => 'VNPay', 'wallet' => 'Ví GoSport', 'vietqr' => 'VietQR', 'cash' => 'Tiền mặt tại sân', 'transfer' => 'Chuyển khoản'][$booking->invoice->payment_method] ?? $booking->invoice->payment_method }}</strong></div>
        </section>

        <section>
            <h2>Thông tin cụm sân</h2>
            <div class="muted">{{ $booking->venue->name }} · {{ $booking->venue->address }}, {{ $booking->venue->district }}, {{ $booking->venue->city }}</div>
            <div class="muted">Ngày đặt: {{ $booking->booking_date->format('d/m/Y') }} · Hotline: {{ $booking->venue->phone }}</div>
        </section>

        <section>
            <h2>Chi tiết sân</h2>
            <table>
                <thead><tr><th>Sân</th><th>Khung giờ</th><th class="right">Thời lượng</th><th class="right">Thành tiền</th></tr></thead>
                <tbody>
                    @foreach($booking->items as $item)
                        <tr>
                            <td>{{ $item->court?->name ?? 'Sân con' }}</td>
                            <td>{{ \App\Support\CourtTime::display($item->start_time) }} – {{ \App\Support\CourtTime::display($item->end_time) }}</td>
                            <td class="right">{{ $item->duration_minutes }} phút</td>
                            <td class="right">{{ number_format((float) $item->amount, 0, ',', '.') }} đ</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        @if($booking->services->isNotEmpty())
            <section>
                <h2>Dịch vụ đi kèm</h2>
                <table>
                    <thead><tr><th>Dịch vụ</th><th class="right">Số lượng</th><th class="right">Đơn giá</th><th class="right">Thành tiền</th></tr></thead>
                    <tbody>
                        @foreach($booking->services as $service)
                            <tr>
                                <td>{{ $service->product_name }}</td>
                                <td class="right">{{ $service->quantity }}</td>
                                <td class="right">{{ number_format((float) $service->unit_price, 0, ',', '.') }} đ</td>
                                <td class="right">{{ number_format((float) $service->total_price, 0, ',', '.') }} đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        <div class="summary">
            <div><span>Tạm tính</span><strong>{{ number_format((float) $booking->invoice->subtotal, 0, ',', '.') }} đ</strong></div>
            <div><span>Giảm giá / ưu đãi</span><strong class="paid">-{{ number_format((float) $booking->discount_amount, 0, ',', '.') }} đ</strong></div>
            <div class="total"><span>Tổng thanh toán</span><span>{{ number_format((float) $booking->invoice->total, 0, ',', '.') }} đ</span></div>
            <div><span>Đã thanh toán</span><strong class="paid">{{ number_format($paidAmount, 0, ',', '.') }} đ</strong></div>
            <div><span>Còn phải thanh toán</span><strong>0 đ</strong></div>
        </div>

        <div class="note">Biên nhận này được tạo tự động bởi hệ thống GoSport và xác nhận đơn đặt sân đã thanh toán đủ.</div>
    </main>
</body>
</html>
