@extends('layouts.admin')

@section('title', 'Đối soát thanh toán - GoSport')
@section('page_title', 'Đối soát thanh toán')

@section('content')
<div class="space-y-5">
    <section class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
        Số liệu lấy từ payment ledger GoSport: giao dịch VNPay, VietQR, MoMo và ZaloPay đã ghi nhận thành công trừ các khoản hoàn đã xử lý. Đây chưa phải so khớp với file sao kê chính thức của nhà cung cấp; VietQR chuyển khoản cần nhân viên xác nhận.
    </section>
    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
        <label class="text-xs font-bold text-slate-600">Từ ngày<input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block rounded-lg border-slate-200 text-sm"></label>
        <label class="text-xs font-bold text-slate-600">Đến ngày<input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block rounded-lg border-slate-200 text-sm"></label>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white">Xem đối soát</button>
        @foreach($errors->all() as $error)<span class="text-xs font-semibold text-rose-600" role="alert">{{ $error }}</span>@endforeach
    </form>
    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([['VNPay', $totals['vnpay']], ['VietQR', $totals['vietqr']], ['MoMo', $totals['momo']], ['ZaloPay', $totals['zalopay']], ['Giao dịch', $totals['payment_count']], ['Đã hoàn', $totals['refunded']], ['Ròng', $totals['net']]] as [$label, $value])
            <div class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">{{ $label }}</p><p class="mt-1 text-lg font-black text-slate-900">{{ is_numeric($value) && $label !== 'Giao dịch' ? number_format((float) $value, 0, ',', '.').' đ' : number_format((float) $value, 0, ',', '.') }}</p></div>
        @endforeach
    </section>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Cụm sân</th><th class="px-4 py-3 text-right">Số giao dịch</th><th class="px-4 py-3 text-right">VNPay thành công</th><th class="px-4 py-3 text-right">VietQR xác nhận</th><th class="px-4 py-3 text-right">MoMo</th><th class="px-4 py-3 text-right">ZaloPay</th><th class="px-4 py-3 text-right">Đã hoàn</th><th class="px-4 py-3 text-right">Ròng</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rows as $row)
                    <tr><td class="px-4 py-3 font-semibold">{{ $row['venue'] }}</td><td class="px-4 py-3 text-right">{{ number_format($row['payment_count']) }}</td><td class="px-4 py-3 text-right">{{ number_format($row['vnpay'], 0, ',', '.') }} đ</td><td class="px-4 py-3 text-right">{{ number_format($row['vietqr'], 0, ',', '.') }} đ</td><td class="px-4 py-3 text-right">{{ number_format($row['momo'], 0, ',', '.') }} đ</td><td class="px-4 py-3 text-right">{{ number_format($row['zalopay'], 0, ',', '.') }} đ</td><td class="px-4 py-3 text-right text-rose-700">{{ number_format($row['refunded'], 0, ',', '.') }} đ</td><td class="px-4 py-3 text-right font-bold">{{ number_format($row['net'], 0, ',', '.') }} đ</td></tr>
                @empty <tr><td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Không có cụm sân hoặc giao dịch trong kỳ.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
