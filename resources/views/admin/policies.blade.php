@extends('layouts.admin')

@section('title', 'Chính sách chung - GoSport')
@section('page_title', 'Chính sách chung')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('success') }}</div>@endif
    @foreach($errors->all() as $error)<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $error }}</div>@endforeach
    <form method="POST" action="{{ route('admin.policies.update') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf @method('PUT')
        <div><h2 class="text-lg font-bold text-slate-900">Mặc định hủy và hoàn tiền</h2><p class="mt-1 text-sm text-slate-500">Áp dụng cho cụm sân chưa cấu hình riêng. Thay đổi chỉ áp dụng cho quyết định hủy mới.</p></div>
        <label class="block text-xs font-bold text-slate-700">Số giờ tối thiểu trước giờ chơi để đủ điều kiện hoàn
            <input name="cancellation_cutoff_hours" type="number" min="0" max="8760" step="1" required value="{{ old('cancellation_cutoff_hours', $cutoffHours) }}" class="mt-1 block w-full rounded-xl border-slate-200 text-sm">
        </label>
        <label class="block text-xs font-bold text-slate-700">Tỷ lệ hoàn khoản đã thanh toán khi đủ điều kiện (%)
            <input name="cancellation_refund_percentage" type="number" min="0" max="100" step="0.01" required value="{{ old('cancellation_refund_percentage', $refundPercentage) }}" class="mt-1 block w-full rounded-xl border-slate-200 text-sm">
        </label>
        <div class="border-t border-slate-100 pt-5">
            <h2 class="text-lg font-bold text-slate-900">Cổng thanh toán và phí nền tảng</h2>
            <p class="mt-1 text-sm text-slate-500">Phí được chụp lại trên từng giao dịch online khi giao dịch được tạo. Thay đổi mới không sửa phí đã chụp trên các giao dịch trước đó.</p>
            <label class="mt-4 block text-xs font-bold text-slate-700">Hoa hồng nền tảng (%)
                <input name="platform_fee_rate_percent" type="number" min="0" max="100" step="0.01" required value="{{ old('platform_fee_rate_percent', $feeRate) }}" class="mt-1 block w-full rounded-xl border-slate-200 text-sm">
            </label>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach(['vnpay' => 'VNPay'] as $key => $label)
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 p-3 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="payment_gateway_{{ $key }}_enabled" value="1" @checked(old('payment_gateway_'.$key.'_enabled', $paymentGateways[$key])) class="rounded border-slate-300 text-blue-600">
                        <span>Bật {{ $label }}<small class="mt-1 block font-normal {{ $gatewayConfigReady[$key] ? 'text-emerald-700' : 'text-amber-700' }}">Cấu hình .env: {{ $gatewayConfigReady[$key] ? 'đã có thông tin bắt buộc' : 'còn thiếu thông tin bắt buộc' }}</small></span>
                    </label>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-slate-500">Khóa API và thông tin bí mật tiếp tục lấy từ file .env của máy chủ; không lưu bí mật cổng thanh toán trong cơ sở dữ liệu.</p>
        </div>
        <div class="flex justify-end"><button class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700">Lưu chính sách chung</button></div>
    </form>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <h2 class="text-lg font-bold text-slate-900">Điều khoản sử dụng</h2>
        <p class="mt-1 text-sm text-slate-600">Quản trị nội dung điều khoản trong mục Nội dung và banner, chọn loại “Điều khoản sử dụng”, rồi xuất bản. Khách xem tại <a class="font-bold text-blue-700 underline" href="{{ route('terms') }}" target="_blank">/terms</a>.</p>
        <a href="{{ route('admin.content.index') }}" class="mt-4 inline-flex rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Mở quản lý nội dung</a>
    </section>
</div>
@endsection
