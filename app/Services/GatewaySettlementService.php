<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;

class GatewaySettlementService
{
    public function __construct(
        private readonly CourtAvailabilityService $availability,
        private readonly BookingService $bookings,
        private readonly BookingNotifier $notifier
    ) {}

    /** Apply a provider callback once, keeping payment and booking state atomic. */
    public function apply(PaymentTransaction $transaction, bool $success, array $payload, ?string $providerTransactionId, string $event, ?string $ip): bool
    {
        return DB::transaction(function () use ($transaction, $success, $payload, $providerTransactionId, $event, $ip): bool {
            $payment = PaymentTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $booking = $payment->booking_id
                ? Booking::query()->whereKey($payment->booking_id)->lockForUpdate()->first()
                : null;

            DB::table('payment_events')->insert([
                'payment_transaction_id' => $payment->id,
                'event_type' => $event,
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip_address' => $ip,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (! $booking || $payment->status === 'succeeded') {
                return (bool) $booking;
            }

            $payment->gateway_response = $payload;
            $payment->gateway_transaction_id = $providerTransactionId;
            if (! $success) {
                if ($payment->status !== 'failed') {
                    $payment->status = 'failed';
                    $payment->save();
                }

                return true;
            }

            $payment->status = 'succeeded';
            $payment->paid_at = now();
            $payment->save();

            $holdExpired = $booking->status === 'pending_payment'
                && $booking->created_at->lte(now()->subMinutes((int) config('booking.payment_hold_minutes', 3)));
            if ($holdExpired) {
                $booking->update(['status' => 'expired']);
                $this->bookings->releaseServiceInventory($booking);
                $this->bookings->releaseVoucherRedemption($booking, 'Thanh toán đến sau khi thời gian giữ sân đã hết.');
                $booking->statusHistories()->create([
                    'old_status' => 'pending_payment', 'new_status' => 'expired',
                    'changed_by_user_id' => null, 'reason' => 'Thời gian giữ sân hết trước khi cổng thanh toán xác nhận.',
                ]);
            }

            $paidBefore = (float) PaymentTransaction::query()->where('booking_id', $booking->id)
                ->where('status', 'succeeded')->where('id', '!=', $payment->id)->sum('amount');
            $overpaid = $paidBefore + (float) $payment->amount > (float) $booking->final_amount;
            $unavailable = false;
            if (! in_array($booking->status, ['cancelled', 'expired'], true)
                && $booking->payment_status !== 'paid' && ! $overpaid && ! $holdExpired) {
                $unavailable = ! $this->availability->lockBookingCourtsAndCheckConflicts($booking);
            }

            if (in_array($booking->status, ['cancelled', 'expired'], true)
                || $booking->payment_status === 'paid' || $overpaid || $holdExpired || $unavailable) {
                $reason = match (true) {
                    $booking->status === 'cancelled' => 'Thanh toán được xác nhận sau khi đơn đã hủy.',
                    $booking->status === 'expired' || $holdExpired => 'Thanh toán được xác nhận sau khi hết thời gian giữ chỗ.',
                    $booking->payment_status === 'paid' => 'Đơn đã được thanh toán đủ trước callback này.',
                    $overpaid => 'Khoản thanh toán vượt số dư còn phải trả.',
                    default => 'Khung giờ đã được đặt trước khi cổng xác nhận thanh toán.',
                };
                if ($unavailable && ! in_array($booking->status, ['cancelled', 'expired'], true)) {
                    $oldStatus = $booking->status;
                    $booking->update(['status' => 'cancelled']);
                    $this->bookings->releaseServiceInventory($booking);
                    if ($oldStatus === 'pending_payment') {
                        $this->bookings->releaseVoucherRedemption($booking, 'Đơn chờ thanh toán bị hủy do khung giờ không còn trống.');
                    }
                    $booking->statusHistories()->create([
                        'old_status' => 'pending_payment', 'new_status' => 'cancelled',
                        'changed_by_user_id' => null, 'reason' => $reason,
                    ]);
                }
                $refundId = DB::table('refunds')->insertGetId([
                    'booking_id' => $booking->id, 'payment_transaction_id' => $payment->id,
                    'amount' => $payment->amount, 'reason' => $reason, 'status' => 'pending',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('payment_events')->insert([
                    'payment_transaction_id' => $payment->id, 'event_type' => 'refund_requested',
                    'payload' => json_encode(['refund_id' => $refundId, 'booking_code' => $booking->booking_code, 'amount' => (float) $payment->amount, 'reason' => $reason], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'ip_address' => $ip, 'created_at' => now(), 'updated_at' => now(),
                ]);

                return true;
            }

            $paidTotal = $paidBefore + (float) $payment->amount;
            $fullyPaid = $paidTotal >= (float) $booking->final_amount;
            $booking->payment_status = $fullyPaid ? 'paid' : 'partially_paid';
            $booking->payment_method = $payment->gateway;
            $wasPending = $booking->status === 'pending_payment';
            if ($wasPending) {
                $booking->status = 'confirmed';
            }
            $booking->save();
            if ($wasPending) {
                $this->notifier->confirmed($booking);
            }
            if ($fullyPaid) {
                $this->bookings->issueInvoice($booking, $payment);
            }

            return true;
        }, 3);
    }
}
