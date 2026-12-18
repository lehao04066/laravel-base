<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CheckIn;
use App\Support\CourtTime;
use Illuminate\Support\Facades\DB;

class CheckInService
{
    /**
     * @param  array<int>|null  $venueIds  Giới hạn cụm sân người check-in được phép (null = không giới hạn).
     */
    public function verifyAndCheckIn(string $ticketCode, ?int $staffId = null, string $method = 'staff_manual', ?array $venueIds = null): array
    {
        $ticketCode = trim($ticketCode);

        return DB::transaction(function () use ($ticketCode, $staffId, $method, $venueIds) {
            $booking = Booking::with(['items', 'user', 'venue'])
                ->when($venueIds !== null, fn ($query) => $query->whereIn('venue_id', $venueIds))
                ->where(function ($query) use ($ticketCode) {
                    $query->where('booking_code', strtoupper($ticketCode))
                        ->orWhere('check_in_token', $ticketCode);
                })
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                return ['success' => false, 'message' => 'Mã vé hoặc mã QR không tồn tại.'];
            }

            if ($booking->payment_status !== 'paid') {
                return ['success' => false, 'message' => 'Đơn cần được thanh toán đủ trước khi check-in.', 'booking' => $booking];
            }

            if ($booking->status === 'checked_in') {
                $checkIn = CheckIn::where('booking_id', $booking->id)->latest('check_in_time')->first();

                return [
                    'success' => false,
                    'message' => 'Đơn này đã được check-in trước đó.',
                    'booking' => $booking,
                    'check_in' => $checkIn,
                ];
            }

            if ($booking->status !== 'confirmed') {
                return ['success' => false, 'message' => 'Đơn phải ở trạng thái Đã xác nhận mới được check-in.', 'booking' => $booking];
            }

            $firstItem = $booking->items->sortBy('start_time')->first();
            $startsToday = $firstItem && CourtTime::at(
                $booking->booking_date->toDateString(), (string) $firstItem->start_time
            )->isToday();
            if (! $startsToday) {
                return ['success' => false, 'message' => 'Chỉ được check-in vào ngày đặt sân.', 'booking' => $booking];
            }

            $checkIns = [];
            foreach ($booking->items as $item) {
                $checkIns[] = CheckIn::updateOrCreate(
                    ['booking_id' => $booking->id, 'court_id' => $item->court_id],
                    [
                        'check_in_time' => now(),
                        'method' => $method,
                        'verified_by_staff_id' => $staffId,
                    ]
                );
            }

            $booking->update(['status' => 'checked_in']);
            $booking->statusHistories()->create([
                'old_status' => 'confirmed',
                'new_status' => 'checked_in',
                'changed_by_user_id' => $staffId,
                'reason' => 'Check-in thành công tại quầy lễ tân bằng mã vé/QR.',
            ]);

            return [
                'success' => true,
                'message' => "Đã check-in thành công đơn {$booking->booking_code}.",
                'booking' => $booking,
                'check_ins' => $checkIns,
            ];
        });
    }
}
