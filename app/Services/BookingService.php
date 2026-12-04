<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\VoucherRedemption;
use App\Models\Venue;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    protected CourtAvailabilityService $availabilityService;
    protected PricingService $pricingService;
    protected VoucherService $voucherService;

    public function __construct(
        CourtAvailabilityService $availabilityService,
        PricingService $pricingService,
        VoucherService $voucherService
    ) {
        $this->availabilityService = $availabilityService;
        $this->pricingService = $pricingService;
        $this->voucherService = $voucherService;
    }

    /**
     * Create a booking with atomic database transactions and concurrency locking.
     */
    public function createBooking(
        User $user,
        Venue $venue,
        string $date,
        array $slots, // [['court_id' => 1, 'start_time' => '18:00:00', 'end_time' => '19:00:00'], ...]
        ?string $notes = null,
        ?string $voucherCode = null,
        string $paymentMethod = 'cash'
    ): Booking {
        if (empty($slots)) {
            throw new Exception("Vui lòng chọn ít nhất một khung giờ đặt sân.");
        }

        // Sort slot court IDs to prevent database deadlocks on concurrent bookings
        usort($slots, function ($a, $b) {
            if ($a['court_id'] === $b['court_id']) {
                return strcmp($a['start_time'], $b['start_time']);
            }
            return $a['court_id'] <=> $b['court_id'];
        });

        if (! in_array($paymentMethod, ['wallet', 'vietqr', 'cash'], true)) {
            throw new Exception('Phương thức thanh toán không hợp lệ.');
        }

        return DB::transaction(function () use ($user, $venue, $date, $slots, $notes, $voucherCode, $paymentMethod) {
            $totalAmount = 0.00;
            $itemsData = [];

            foreach ($slots as $slot) {
                $courtId = (int)$slot['court_id'];
                $startTime = strlen($slot['start_time']) === 5 ? $slot['start_time'] . ':00' : $slot['start_time'];
                $endTime = strlen($slot['end_time']) === 5 ? $slot['end_time'] . ':00' : $slot['end_time'];

                // 1. Lock court row to prevent race conditions / double bookings
                $court = Court::where('id', $courtId)->lockForUpdate()->firstOrFail();

                // 2. Strict backend availability check
                if (!$this->availabilityService->isSlotAvailable($courtId, $date, $startTime, $endTime)) {
                    throw new Exception("Sân {$court->name} vào khung giờ {$startTime} - {$endTime} không khả dụng hoặc vừa có người đặt.");
                }

                // 3. Calculate price per slot on the server
                $pricing = $this->pricingService->calculateSlotPrice($court, $date, $startTime, $endTime);
                $totalAmount += $pricing['amount'];

                $itemsData[] = [
                    'court_id' => $courtId,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'duration_minutes' => $pricing['duration_minutes'],
                    'hourly_rate' => $pricing['hourly_rate'],
                    'amount' => $pricing['amount'],
                ];
            }

            // 4. Validate voucher on the server after calculating the real order total
            $discountAmount = 0.00;
            $voucher = null;
            if ($voucherCode) {
                $voucherResult = $this->voucherService->applyVoucher($voucherCode, $totalAmount, $user->id);
                if (! $voucherResult['valid']) {
                    throw new Exception($voucherResult['message']);
                }

                $discountAmount = $voucherResult['discount'];
                $voucher = $voucherResult['voucher'];
            }

            // 5. Generate unique booking code & check-in token
            $bookingCode = 'GS-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            $checkInToken = 'GSCK-' . Str::uuid()->toString();

            $finalAmount = max(0.00, $totalAmount - $discountAmount);
            $wallet = null;
            if ($paymentMethod === 'wallet' && $finalAmount > 0) {
                $wallet = WalletAccount::where('user_id', $user->id)->lockForUpdate()->first();
                if (! $wallet || $wallet->status !== 'active') {
                    throw new Exception('Ví GoSport chưa sẵn sàng để thanh toán.');
                }
                if ((float) $wallet->balance - (float) $wallet->frozen_balance < $finalAmount) {
                    throw new Exception('Số dư khả dụng trong Ví GoSport không đủ.');
                }
            }

            // Create the booking and payment records atomically with the slot reservation.
            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => $user->id,
                'venue_id' => $venue->id,
                'booking_date' => $date,
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'final_amount' => $finalAmount,
                'status' => $paymentMethod === 'vietqr' && $finalAmount > 0 ? 'pending_payment' : 'confirmed',
                'payment_status' => $paymentMethod === 'wallet' || $finalAmount <= 0 ? 'paid' : 'unpaid',
                'payment_method' => $paymentMethod,
                'check_in_token' => $checkInToken,
                'notes' => $notes,
            ]);

            $payment = PaymentTransaction::create([
                'transaction_code' => 'GS'.$booking->id.'-'.Str::upper(Str::random(12)),
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'gateway' => $paymentMethod,
                'amount' => $finalAmount,
                'currency' => 'VND',
                'status' => $paymentMethod === 'wallet' || $finalAmount <= 0 ? 'succeeded' : 'pending',
                'paid_at' => $paymentMethod === 'wallet' || $finalAmount <= 0 ? now() : null,
            ]);

            if ($paymentMethod === 'wallet' && $finalAmount > 0 && $wallet) {
                $balanceAfter = (float) $wallet->balance - $finalAmount;
                $wallet->update(['balance' => $balanceAfter]);
                $wallet->ledgerEntries()->create([
                    'type' => 'booking_payment',
                    'amount' => $finalAmount,
                    'balance_after' => $balanceAfter,
                    'description' => 'Thanh toán đặt sân '.$booking->booking_code,
                    'reference_id' => $payment->transaction_code,
                ]);
            }

            if ($paymentMethod === 'vietqr' && $finalAmount > 0) {
                $bankId = config('services.vietqr.bank_id');
                $accountNo = config('services.vietqr.account_no');
                $accountName = config('services.vietqr.account_name');
                $payment->update(['gateway_response' => [
                    'transfer_content' => $booking->booking_code,
                    'qr_url' => $bankId && $accountNo
                        ? 'https://img.vietqr.io/image/'.rawurlencode($bankId).'-'.rawurlencode($accountNo).'-compact2.png?'.http_build_query([
                            'amount' => (int) round($finalAmount),
                            'addInfo' => $booking->booking_code,
                            'accountName' => $accountName,
                        ])
                        : null,
                ]]);
            }

            // 6. Record voucher use only after the booking is created successfully
            if ($voucher && $discountAmount > 0) {
                VoucherRedemption::create([
                    'voucher_id' => $voucher->id,
                    'user_id' => $user->id,
                    'booking_id' => $booking->id,
                    'discount_applied' => $discountAmount,
                    'redeemed_at' => now(),
                ]);

                $voucher->increment('used_count');
            }

            // 7. Create booking items
            foreach ($itemsData as $item) {
                $booking->items()->create($item);
            }

            // 8. Record initial status history
            $booking->statusHistories()->create([
                'old_status' => null,
                'new_status' => $booking->status,
                'changed_by_user_id' => $user->id,
                'reason' => $paymentMethod === 'wallet'
                    ? 'Đặt sân và thanh toán bằng Ví GoSport'
                    : ($paymentMethod === 'vietqr' ? 'Đặt sân, chờ thanh toán VietQR' : 'Đặt sân, thanh toán tiền mặt tại sân'),
            ]);

            return $booking;
        });
    }

    /**
     * Cancel booking, release time slot, and record status history.
     */
    public function cancelBooking(Booking $booking, User $user, string $reason): array
    {
        return DB::transaction(function () use ($booking, $user, $reason) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status === 'cancelled') {
                return ['success' => false, 'message' => 'Đơn đặt sân này đã được hủy trước đó.'];
            }
            if (! in_array($booking->status, ['pending_payment', 'confirmed'], true)) {
                return ['success' => false, 'message' => 'Chỉ có thể hủy đơn đang chờ thanh toán hoặc đã xác nhận.'];
            }

            $items = $booking->items()->orderBy('start_time')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                return ['success' => false, 'message' => 'Không tìm thấy khung giờ của đơn để xác thực việc hủy.'];
            }

            foreach ($items as $item) {
                $slotStartsAt = Carbon::parse($booking->booking_date->toDateString().' '.$item->start_time);
                if ($slotStartsAt->lte(now())) {
                    return ['success' => false, 'message' => 'Không thể hủy đơn sau khi khung giờ đã bắt đầu.'];
                }
            }

            $oldStatus = $booking->status;

            $payments = PaymentTransaction::where('booking_id', $booking->id)
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($payments as $payment) {
                if (in_array($payment->status, ['pending', 'processing'], true)) {
                    $payment->update(['status' => 'cancelled']);
                    continue;
                }

                if ($payment->status !== 'succeeded' || (float) $payment->amount <= 0) {
                    continue;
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
            }

            $booking->update(['status' => 'cancelled']);

            $booking->statusHistories()->create([
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'changed_by_user_id' => $user->id,
                'reason' => $reason,
            ]);

            return [
                'success' => true,
                'message' => 'Đã hủy đơn đặt sân. Khung giờ đã được giải phóng; yêu cầu hoàn tiền (nếu có) đã được tạo để xử lý.',
                'booking' => $booking,
            ];
        });
    }
}
