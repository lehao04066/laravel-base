<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class GatewayPaymentInitiator
{
    public function __construct(private readonly CourtAvailabilityService $availability) {}

    public function begin(Booking $booking, string $gateway, ?string $ip): PaymentTransaction
    {
        if ($gateway !== 'vnpay') {
            throw new RuntimeException('Cổng thanh toán không hợp lệ.');
        }
        if (! PlatformPaymentSettings::gatewayEnabled($gateway)) {
            throw new RuntimeException('Cổng thanh toán này hiện đang tạm ngưng. Vui lòng chọn phương thức khác.');
        }

        return DB::transaction(function () use ($booking, $gateway, $ip): PaymentTransaction {
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedBooking->status, ['cancelled', 'expired'], true) || $lockedBooking->payment_status === 'paid') {
                throw new RuntimeException('Đơn không còn đủ điều kiện thanh toán.');
            }
            if ($lockedBooking->status === 'pending_payment'
                && $lockedBooking->created_at->lte(now()->subMinutes((int) config('booking.payment_hold_minutes', 3)))) {
                throw new RuntimeException('Thời gian giữ sân đã hết. Vui lòng chọn lại khung giờ để đặt sân.');
            }
            if (! $this->availability->lockBookingCourtsAndCheckAvailability($lockedBooking)) {
                throw new RuntimeException('Khung giờ của đơn không còn khả dụng. Vui lòng liên hệ GoSport trước khi thanh toán.');
            }

            $paid = (float) PaymentTransaction::query()->where('booking_id', $lockedBooking->id)->where('status', 'succeeded')->sum('amount');
            $due = max(0, (float) $lockedBooking->final_amount - $paid);
            $pending = PaymentTransaction::query()->where('booking_id', $lockedBooking->id)
                ->where('gateway', $gateway)->where('status', 'pending')->latest('id')->lockForUpdate()->first();
            if ($pending && (float) $pending->amount <= $due) {
                return $pending;
            }
            if ($pending) {
                $pending->update(['status' => 'cancelled']);
                $pending = null;
            }

            $otherPending = PaymentTransaction::query()->where('booking_id', $lockedBooking->id)
                ->where('status', 'pending')->whereNotIn('gateway', [$gateway, 'vietqr'])->exists();
            $otherProcessing = PaymentTransaction::query()->where('booking_id', $lockedBooking->id)
                ->where('status', 'processing')->where('gateway', '!=', $gateway)->exists();
            if ($otherPending || $otherProcessing) {
                throw new RuntimeException('Đơn đang có khoản thanh toán khác được xử lý. Vui lòng chờ xác nhận.');
            }

            foreach (PaymentTransaction::query()->where('booking_id', $lockedBooking->id)->where('gateway', 'vietqr')
                ->where('status', 'pending')->lockForUpdate()->get() as $vietQrPayment) {
                $vietQrPayment->update(['status' => 'cancelled']);
                DB::table('payment_events')->insert([
                    'payment_transaction_id' => $vietQrPayment->id,
                    'event_type' => 'gateway_switch_cancelled',
                    'payload' => json_encode(['from_gateway' => 'vietqr', 'to_gateway' => $gateway, 'reason' => 'Khách đổi cổng trước khi đối soát VietQR.'], JSON_UNESCAPED_UNICODE),
                    'ip_address' => $ip,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $amount = (int) round($pending?->amount ?? $due);
            if ($amount < 1 || abs($amount - ($pending ? (float) $pending->amount : $due)) > 0.001) {
                throw new RuntimeException('Số tiền thanh toán không hợp lệ.');
            }

            return PaymentTransaction::query()->create([
                'transaction_code' => 'GS'.$lockedBooking->id.'-'.Str::upper(Str::random(12)),
                'booking_id' => $lockedBooking->id,
                'user_id' => $lockedBooking->user_id,
                'gateway' => $gateway,
                'payment_phase' => $paid > 0 ? 'balance' : (((float) $lockedBooking->deposit_amount > 0 && (float) $lockedBooking->deposit_amount < (float) $lockedBooking->final_amount) ? 'deposit' : 'full'),
                'amount' => $amount,
                ...PlatformPaymentSettings::feeSnapshot($gateway, $amount),
                'currency' => 'VND',
                'status' => 'pending',
            ]);
        }, 3);
    }
}
