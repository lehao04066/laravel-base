<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CompleteExpiredBookings extends Command
{
    protected $signature = 'bookings:complete-expired';

    protected $description = 'Hoàn tất booking sau 5 phút kể từ giờ kết thúc (bao gồm gia hạn đang hoạt động).';

    public function handle(): int
    {
        $completedCount = 0;

        Booking::query()
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->whereDate('booking_date', '<=', today())
            ->with('items')
            ->chunkById(100, function ($bookings) use (&$completedCount): void {
                foreach ($bookings as $booking) {
                    $completed = DB::transaction(function () use ($booking): bool {
                        $lockedBooking = Booking::query()
                            ->whereKey($booking->id)
                            ->whereIn('status', ['confirmed', 'checked_in'])
                            ->lockForUpdate()
                            ->with('items')
                            ->first();

                        if (! $lockedBooking || $lockedBooking->items->isEmpty()) {
                            return false;
                        }

                        $endTimes = $lockedBooking->items->map(
                            fn ($item) => $this->bookingEndAt($lockedBooking, $item->end_time)
                        );

                        // Booking gốc vẫn được xem là đang sử dụng đến hết thời gian gia hạn
                        // còn hiệu lực đã tạo từ booking đó.
                        $activeExtensions = Booking::query()
                            ->where('parent_booking_id', $lockedBooking->id)
                            ->whereIn('status', ['pending_payment', 'confirmed', 'checked_in'])
                            ->whereDate('booking_date', $lockedBooking->booking_date)
                            ->with('items')
                            ->get();

                        foreach ($activeExtensions as $extension) {
                            foreach ($extension->items as $item) {
                                $endTimes->push($this->bookingEndAt($extension, $item->end_time));
                            }
                        }

                        $effectiveEnd = $endTimes->max();
                        if (! $effectiveEnd || $effectiveEnd->gt(now()->subMinutes(5))) {
                            return false;
                        }

                        $oldStatus = $lockedBooking->status;
                        $lockedBooking->update(['status' => 'completed']);
                        $lockedBooking->statusHistories()->create([
                            'old_status' => $oldStatus,
                            'new_status' => 'completed',
                            'reason' => 'Hệ thống tự động hoàn tất sau 5 phút kể từ giờ kết thúc sân.',
                        ]);

                        return true;
                    });

                    if ($completed) {
                        $completedCount++;
                    }
                }
            });

        $this->info("Đã tự động hoàn tất {$completedCount} booking.");

        return self::SUCCESS;
    }

    private function bookingEndAt(Booking $booking, string $endTime): Carbon
    {
        return Carbon::parse($booking->booking_date->toDateString().' '.$endTime);
    }
}
