<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Services\BookingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireUnpaidBookingHolds extends Command
{
    protected $signature = 'bookings:expire-unpaid-holds';

    protected $description = 'Giải phóng sân sau khi hết thời gian giữ đơn chưa thanh toán.';

    public function __construct(private readonly BookingService $bookingService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $cutoff = now()->subMinutes((int) config('booking.payment_hold_minutes', 3));
        $expiredCount = 0;

        Booking::query()
            ->where('status', 'pending_payment')
            ->where('created_at', '<=', $cutoff)
            ->select('id')
            ->chunkById(100, function ($bookings) use (&$expiredCount, $cutoff): void {
                foreach ($bookings as $candidate) {
                    $expired = DB::transaction(function () use ($candidate, $cutoff): bool {
                        // Lock payments before the booking to match VNPay callback lock order.
                        $payments = PaymentTransaction::query()
                            ->where('booking_id', $candidate->id)
                            ->whereIn('status', ['pending', 'processing'])
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();

                        $booking = Booking::query()
                            ->whereKey($candidate->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $booking || $booking->status !== 'pending_payment' || $booking->created_at->gt($cutoff)) {
                            return false;
                        }

                        foreach ($payments as $payment) {
                            $payment->update(['status' => 'expired']);
                        }

                        $booking->update(['status' => 'expired']);
                        $this->bookingService->releaseServiceInventory($booking);
                        $this->bookingService->releaseVoucherRedemption($booking, 'Đơn hết hạn do chưa thanh toán trong thời gian giữ sân.');
                        $booking->statusHistories()->create([
                            'old_status' => 'pending_payment',
                            'new_status' => 'expired',
                            'changed_by_user_id' => null,
                            'reason' => 'Tự động hết hạn vì chưa thanh toán trong '.config('booking.payment_hold_minutes', 3).' phút; khung giờ đã được giải phóng.',
                        ]);

                        return true;
                    });

                    if ($expired) {
                        $expiredCount++;
                    }
                }
            });

        $this->info("Đã giải phóng {$expiredCount} đơn chưa thanh toán quá thời hạn giữ sân.");

        return self::SUCCESS;
    }
}
