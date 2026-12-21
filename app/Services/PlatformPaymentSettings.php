<?php

namespace App\Services;

use App\Models\PlatformSetting;

class PlatformPaymentSettings
{
    public const ONLINE_GATEWAYS = ['vnpay'];
    public const FEE_GATEWAYS = ['vnpay', 'momo', 'zalopay', 'vietqr'];

    public static function feeRate(): float
    {
        return min(100, max(0, (float) PlatformSetting::read(
            'platform_fee_rate_percent',
            (float) config('platform.fee_rate_percent', 5)
        )));
    }

    public static function gatewayEnabled(string $gateway): bool
    {
        if (! in_array($gateway, self::FEE_GATEWAYS, true)) {
            return true;
        }

        return (bool) PlatformSetting::read('payment_gateway_'.$gateway.'_enabled', 1);
    }

    /** Snapshot the configured platform commission on an individual online payment. */
    public static function feeSnapshot(string $gateway, float|int $amount): array
    {
        if (! in_array($gateway, self::ONLINE_GATEWAYS, true)) {
            return ['platform_fee_rate' => null, 'platform_fee_amount' => null];
        }

        $rate = self::feeRate();

        return [
            'platform_fee_rate' => $rate,
            'platform_fee_amount' => round((float) $amount * $rate / 100, 0),
        ];
    }
}
