<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PlatformSetting;
use App\Services\PlatformPaymentSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPolicyController extends Controller
{
    public function index()
    {
        $this->authorizeSuperAdmin();

        return view('admin.policies', [
            'cutoffHours' => PlatformSetting::read('booking_cancel_cutoff_hours', (int) config('booking.cancellation.cutoff_hours', 24)),
            'refundPercentage' => PlatformSetting::read('booking_refund_percentage', (float) config('booking.cancellation.refund_percentage', 100)),
            'feeRate' => PlatformPaymentSettings::feeRate(),
            'paymentGateways' => collect(PlatformPaymentSettings::ONLINE_GATEWAYS)
                ->mapWithKeys(fn (string $gateway) => [$gateway => PlatformPaymentSettings::gatewayEnabled($gateway)])->all(),
            'gatewayConfigReady' => [
                'vnpay' => filled(config('services.vnpay.tmn_code')) && filled(config('services.vnpay.hash_secret')),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'cancellation_cutoff_hours' => ['required', 'integer', 'min:0', 'max:8760'],
            'cancellation_refund_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'platform_fee_rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $before = [
            'cutoff_hours' => PlatformSetting::read('booking_cancel_cutoff_hours', (int) config('booking.cancellation.cutoff_hours', 24)),
            'refund_percentage' => PlatformSetting::read('booking_refund_percentage', (float) config('booking.cancellation.refund_percentage', 100)),
            'platform_fee_rate_percent' => PlatformPaymentSettings::feeRate(),
            'gateways' => collect(PlatformPaymentSettings::ONLINE_GATEWAYS)
                ->mapWithKeys(fn (string $gateway) => [$gateway => PlatformPaymentSettings::gatewayEnabled($gateway)])->all(),
        ];
        DB::transaction(function () use ($data): void {
            PlatformSetting::updateOrCreate(['key' => 'booking_cancel_cutoff_hours'], ['value' => (string) $data['cancellation_cutoff_hours']]);
            PlatformSetting::updateOrCreate(['key' => 'booking_refund_percentage'], ['value' => (string) $data['cancellation_refund_percentage']]);
            PlatformSetting::updateOrCreate(['key' => 'platform_fee_rate_percent'], ['value' => (string) $data['platform_fee_rate_percent']]);
        });
        foreach (PlatformPaymentSettings::ONLINE_GATEWAYS as $gateway) {
            PlatformSetting::updateOrCreate(
                ['key' => 'payment_gateway_'.$gateway.'_enabled'],
                ['value' => $request->boolean('payment_gateway_'.$gateway.'_enabled') ? '1' : '0']
            );
        }
        ActivityLog::record($request->user(), null, 'policy.platform_payment_updated', null, 'Cập nhật chính sách, phí nền tảng và cổng thanh toán.', $before, [
            'cutoff_hours' => (int) $data['cancellation_cutoff_hours'],
            'refund_percentage' => (float) $data['cancellation_refund_percentage'],
            'platform_fee_rate_percent' => (float) $data['platform_fee_rate_percent'],
            'gateways' => collect(PlatformPaymentSettings::ONLINE_GATEWAYS)
                ->mapWithKeys(fn (string $gateway) => [$gateway => $request->boolean('payment_gateway_'.$gateway.'_enabled')])->all(),
        ]);

        return back()->with('success', 'Đã lưu chính sách, phí nền tảng và trạng thái cổng thanh toán. Cụm sân có chính sách riêng tiếp tục áp dụng chính sách riêng.');
    }
}
