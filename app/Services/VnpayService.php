<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class VnpayService
{
    public function __construct(
        private CourtAvailabilityService $availabilityService,
        private BookingService $bookingService
    ) {}

    public function createPaymentUrl(Booking $booking, string $ipAddress, ?string $callbackUrl = null): string
    {
        if (! PlatformPaymentSettings::gatewayEnabled('vnpay')) {
            throw new RuntimeException('Cổng VNPay hiện đang tạm ngưng. Vui lòng chọn phương thức khác.');
        }

        return DB::transaction(function () use ($booking, $ipAddress, $callbackUrl) {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $holdExpired = $lockedBooking->status === 'pending_payment'
                && $lockedBooking->created_at->lte(now()->subMinutes((int) config('booking.payment_hold_minutes', 3)));
            if ($holdExpired || $lockedBooking->status === 'expired') {
                throw new RuntimeException('Thời gian giữ sân đã hết. Vui lòng chọn lại khung giờ để đặt sân.');
            }
            if (! $this->availabilityService->lockBookingCourtsAndCheckConflicts($lockedBooking)) {
                throw new RuntimeException('Khung giờ của đơn không còn khả dụng. Vui lòng liên hệ GoSport trước khi thanh toán.');
            }

            return $this->buildPaymentUrl($lockedBooking, $ipAddress, $callbackUrl);
        });
    }

    private function buildPaymentUrl(Booking $booking, string $ipAddress, ?string $callbackUrl): string
    {
        $tmnCode = (string) config('services.vnpay.tmn_code');
        $secret = (string) config('services.vnpay.hash_secret');
        $returnUrl = $callbackUrl ?: (config('services.vnpay.return_url') ?: route('vnpay.return'));
        if ($tmnCode === '' || $secret === '') {
            throw new RuntimeException('Chưa cấu hình VNPAY_TMN_CODE và VNPAY_HASH_SECRET.');
        }
        if ($booking->payment_status === 'paid' || in_array($booking->status, ['cancelled', 'expired'], true)) {
            throw new RuntimeException('Đơn này không còn đủ điều kiện thanh toán.');
        }
        $paidAmount = (float) PaymentTransaction::where('booking_id', $booking->id)->where('status', 'succeeded')->sum('amount');
        $amountDue = max(0, (float) $booking->final_amount - $paidAmount);
        $transaction = PaymentTransaction::query()
            ->where('booking_id', $booking->id)->where('gateway', 'vnpay')
            ->where('status', 'pending')->latest('id')->first();
        // A newly created booking can have a pending VNPay transaction for only
        // its deposit. Reuse that amount so the gateway charges the selected due
        // amount instead of silently turning a deposit into full payment.
        if ($transaction && (float) $transaction->amount <= $amountDue) {
            $amountDue = (float) $transaction->amount;
        } elseif ($transaction) {
            $transaction->update(['status' => 'cancelled']);
            $transaction = null;
        }
        if (! $transaction && $paidAmount === 0.0) {
            $failedDeposit = $booking->paymentTransactions()
                ->where('gateway', 'vnpay')->where('payment_phase', 'deposit')
                ->where('status', 'failed')->latest('id')->first();
            if ($failedDeposit) {
                $amountDue = min($amountDue, (float) $failedDeposit->amount);
            }
        }
        $pendingUnsupportedGateway = PaymentTransaction::where('booking_id', $booking->id)
            ->where('status', 'pending')->whereNotIn('gateway', ['vnpay', 'vietqr'])->exists();
        $processingOtherGateway = PaymentTransaction::where('booking_id', $booking->id)
            ->where('status', 'processing')->where('gateway', '!=', 'vnpay')->exists();
        if ($pendingUnsupportedGateway || $processingOtherGateway) {
            throw new RuntimeException('Đơn đang có khoản thanh toán khác được xử lý. Vui lòng chờ xác nhận khoản đó trước.');
        }
        $amount = (int) round($amountDue);
        if ($amount < 1 || abs($amount - $amountDue) > 0.001) {
            throw new RuntimeException('Số tiền thanh toán không hợp lệ.');
        }

        // A pending VietQR transfer cannot be revoked at the bank. Mark it cancelled
        // when the customer switches gateways, retain an audit event, and warn the
        // customer that a transfer already sent must be reconciled before paying again.
        $pendingVietQrTransactions = PaymentTransaction::where('booking_id', $booking->id)
            ->where('gateway', 'vietqr')->where('status', 'pending')->lockForUpdate()->get();
        foreach ($pendingVietQrTransactions as $vietQrPayment) {
            $vietQrPayment->update(['status' => 'cancelled']);
            DB::table('payment_events')->insert([
                'payment_transaction_id' => $vietQrPayment->id,
                'event_type' => 'gateway_switch_cancelled',
                'payload' => json_encode([
                    'from_gateway' => 'vietqr',
                    'to_gateway' => 'vnpay',
                    'reason' => 'Customer switched payment gateway before VietQR reconciliation.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip_address' => $ipAddress,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! $transaction) {
            $transaction = PaymentTransaction::create([
                'transaction_code' => 'GS'.$booking->id.'-'.Str::upper(Str::random(12)),
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'gateway' => 'vnpay',
                'payment_phase' => $paidAmount > 0 ? 'balance' : (((float) $booking->deposit_amount > 0 && (float) $booking->deposit_amount < (float) $booking->final_amount) ? 'deposit' : 'full'),
                'amount' => $amount,
                ...PlatformPaymentSettings::feeSnapshot('vnpay', $amount),
                'currency' => 'VND',
                'status' => 'pending',
            ]);
        }

        // Đơn chờ đặt sân dùng đúng hạn giữ sân, kể cả khi mở lại VNPay.
        // Với đơn đã xác nhận, thời hạn này chỉ áp dụng cho lượt thanh toán số dư.
        $createdAt = now('Asia/Ho_Chi_Minh');
        $expiresAt = $booking->status === 'pending_payment'
            ? $booking->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->addMinutes((int) config('booking.payment_hold_minutes', 3))
            : $createdAt->copy()->addMinutes((int) config('booking.payment_hold_minutes', 3));

        $params = [
            'vnp_Version' => config('services.vnpay.version'),
            'vnp_Command' => config('services.vnpay.command'),
            'vnp_TmnCode' => $tmnCode,
            'vnp_Amount' => (string) ((int) round((float) $transaction->amount) * 100),
            'vnp_CurrCode' => config('services.vnpay.curr_code'),
            'vnp_TxnRef' => $transaction->transaction_code,
            'vnp_OrderInfo' => 'Thanh toan don dat san '.$booking->booking_code,
            'vnp_OrderType' => config('services.vnpay.order_type'),
            'vnp_Locale' => config('services.vnpay.locale'),
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_IpAddr' => $ipAddress,
            'vnp_CreateDate' => $createdAt->format('YmdHis'),
            'vnp_ExpireDate' => $expiresAt->format('YmdHis'),
        ];
        ksort($params);
        // VNPay's v2.1.0 PHP sample uses urlencode() for both the signed
        // payload and the outgoing query string (spaces become '+').
        $query = $this->canonicalQuery($params);
        $signature = hash_hmac('sha512', $query, $secret);

        $transaction->update(['gateway_response' => ['request' => $params]]);

        return rtrim((string) config('services.vnpay.url'), '?').'?'.$query.'&vnp_SecureHash='.$signature;
    }

    public function signedParams(array $input): array
    {
        $params = collect($input)->filter(fn ($value, $key) => str_starts_with((string) $key, 'vnp_')
            && ! in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true))
            ->all();
        ksort($params);

        return $params;
    }

    public function verifySignature(array $input): bool
    {
        $secret = (string) config('services.vnpay.hash_secret');
        $received = (string) ($input['vnp_SecureHash'] ?? '');
        if ($secret === '' || $received === '') {
            return false;
        }
        $query = $this->canonicalQuery($this->signedParams($input));

        return hash_equals(hash_hmac('sha512', $query, $secret), strtolower($received));
    }

    private function canonicalQuery(array $params): string
    {
        return collect($params)
            ->map(fn ($value, $key) => urlencode((string) $key).'='.urlencode((string) $value))
            ->implode('&');
    }

    /** Process a verified callback exactly once; return VNPay's response code. */
    public function processCallback(array $input, string $eventType, ?string $ipAddress): string
    {
        if (! $this->verifySignature($input)) {
            return '97';
        }
        $transaction = PaymentTransaction::where('gateway', 'vnpay')->where('transaction_code', (string) ($input['vnp_TxnRef'] ?? ''))->first();
        if (! $transaction) {
            return '01';
        }
        $expectedAmount = (int) round((float) $transaction->amount) * 100;
        if ((int) ($input['vnp_Amount'] ?? -1) !== $expectedAmount) {
            return '04';
        }

        return DB::transaction(function () use ($transaction, $input, $eventType, $ipAddress) {
            $payment = PaymentTransaction::whereKey($transaction->id)->lockForUpdate()->first();
            $booking = $payment->booking_id ? Booking::whereKey($payment->booking_id)->lockForUpdate()->first() : null;
            DB::table('payment_events')->insert([
                'payment_transaction_id' => $payment->id,
                'event_type' => $eventType,
                'payload' => json_encode($input, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip_address' => $ipAddress,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (! $booking) {
                return '01';
            }
            if ($payment->status === 'succeeded') {
                return '02';
            }

            $success = ($input['vnp_ResponseCode'] ?? '') === '00'
                && ($input['vnp_TransactionStatus'] ?? '') === '00';
            $holdExpired = $booking->status === 'pending_payment'
                && $booking->created_at->lte(now()->subMinutes((int) config('booking.payment_hold_minutes', 3)));
            if ($holdExpired) {
                $booking->update(['status' => 'expired']);
                $this->bookingService->releaseServiceInventory($booking);
                $this->bookingService->releaseVoucherRedemption($booking, 'VNPay phản hồi sau khi thời gian giữ sân đã hết.');
                $booking->statusHistories()->create([
                    'old_status' => 'pending_payment',
                    'new_status' => 'expired',
                    'changed_by_user_id' => null,
                    'reason' => 'Hết thời gian giữ sân trước khi VNPay phản hồi.',
                ]);
            }
            if (! $success && $payment->status === 'failed') {
                return '02';
            }
            $payment->gateway_transaction_id = isset($input['vnp_TransactionNo']) ? (string) $input['vnp_TransactionNo'] : null;
            $payment->gateway_response = $input;
            if ($success) {
                $payment->status = 'succeeded';
                $payment->paid_at = now();
                $alreadyPaid = (float) PaymentTransaction::where('booking_id', $booking->id)
                    ->where('status', 'succeeded')->where('id', '!=', $payment->id)->sum('amount');
                $overpayment = $alreadyPaid + (float) $payment->amount > (float) $booking->final_amount;
                $bookingCancelled = $booking->status === 'cancelled';
                $bookingExpired = $booking->status === 'expired' || $holdExpired;
                $alreadyFullyPaid = $booking->payment_status === 'paid';
                $slotsAvailable = true;
                if (! $bookingCancelled && ! $bookingExpired && ! $alreadyFullyPaid && ! $overpayment) {
                    $slotsAvailable = $this->availabilityService->lockBookingCourtsAndCheckConflicts($booking);
                }

                if ($bookingCancelled || $bookingExpired || $alreadyFullyPaid || $overpayment || ! $slotsAvailable) {
                    $reason = match (true) {
                        $bookingExpired => 'VNPay xác nhận thanh toán sau khi thời gian giữ sân đã hết.',
                        $bookingCancelled => 'VNPay xác nhận thanh toán sau khi đơn đã bị hủy.',
                        $alreadyFullyPaid => 'VNPay xác nhận thanh toán khi đơn đã được thanh toán đủ.',
                        $overpayment => 'VNPay ghi nhận khoản thanh toán vượt số dư còn phải trả.',
                        default => 'Khung giờ đã được khách hàng khác đặt trước khi VNPay xác nhận thanh toán.',
                    };
                    if (! $slotsAvailable && ! $bookingCancelled && ! $alreadyFullyPaid && ! $overpayment) {
                        $oldStatus = $booking->status;
                        $booking->update(['status' => 'cancelled']);
                        $this->bookingService->releaseServiceInventory($booking);
                        if ($oldStatus === 'pending_payment') {
                            $this->bookingService->releaseVoucherRedemption($booking, 'Đơn chờ thanh toán bị hủy do khung giờ không còn trống.');
                        }
                        $booking->statusHistories()->create([
                            'old_status' => $oldStatus,
                            'new_status' => 'cancelled',
                            'changed_by_user_id' => null,
                            'reason' => $reason,
                        ]);
                    }
                    $refundId = DB::table('refunds')->insertGetId([
                        'booking_id' => $booking->id,
                        'payment_transaction_id' => $payment->id,
                        'amount' => $payment->amount,
                        'reason' => $reason,
                        'status' => 'pending',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('payment_events')->insert([
                        'payment_transaction_id' => $payment->id,
                        'event_type' => 'refund_requested',
                        'payload' => json_encode([
                            'refund_id' => $refundId,
                            'booking_code' => $booking->booking_code,
                            'amount' => (float) $payment->amount,
                            'reason' => $reason,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                } else {
                    $paidTotal = $alreadyPaid + (float) $payment->amount;
                    $fullyPaid = $paidTotal >= (float) $booking->final_amount;
                    $booking->payment_status = $fullyPaid ? 'paid' : 'partially_paid';
                    $booking->payment_method = 'vnpay';
                    if ($booking->status === 'pending_payment') {
                        $booking->status = 'confirmed';
                    }
                    $booking->save();
                    if ($fullyPaid) {
                        $this->bookingService->issueInvoice($booking, $payment);
                    }
                }
            } else {
                $payment->status = 'failed';
            }
            $payment->save();

            return '00';
        });
    }
}
