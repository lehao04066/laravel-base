<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\RecurringContract;
use App\Models\User;
use Carbon\Carbon;
use Exception;

/**
 * Sinh và quản lý các buổi (đơn đặt sân) của một hợp đồng lịch cố định.
 */
class RecurringBookingService
{
    public function __construct(private readonly BookingService $bookingService) {}

    /**
     * Tạo đơn cho từng buổi trong khoảng hợp đồng (tối đa $weeks tuần tới nếu không có ngày kết thúc).
     *
     * @return array{created: int, skipped: array<int, string>}
     */
    public function generate(RecurringContract $contract, int $weeks = 8): array
    {
        if ($contract->status !== 'active' || ! $contract->court_id) {
            throw new Exception('Hợp đồng phải đang hoạt động và có chọn sân con.');
        }

        $contract->loadMissing(['user', 'venue']);
        $date = Carbon::parse(max($contract->start_date->toDateString(), today()->toDateString()));
        $lastDate = $contract->end_date ?? today()->addWeeks($weeks);
        $created = 0;
        $skipped = [];

        while ($date->dayOfWeek !== (int) $contract->day_of_week) {
            $date->addDay();
        }

        for (; $date->lte($lastDate); $date->addWeek()) {
            if ($this->sessionExists($contract, $date)) {
                continue;
            }

            try {
                $booking = $this->bookingService->createBooking(
                    $contract->user,
                    $contract->venue,
                    $date->toDateString(),
                    [['court_id' => $contract->court_id, 'start_time' => $contract->start_time, 'end_time' => $contract->end_time]],
                    'Lịch cố định #'.$contract->id,
                    null,
                    'cash',
                    'full'
                );
                $booking->update(['recurring_contract_id' => $contract->id]);
                $created++;
            } catch (Exception) {
                $skipped[] = $date->format('d/m/Y');
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * Sửa cả chuỗi: hủy các buổi chưa diễn ra rồi sinh lại theo lịch mới.
     */
    public function updateChain(RecurringContract $contract, User $admin, array $data): array
    {
        $this->cancelFutureSessions($contract, $admin, 'Đổi lịch cố định');
        $contract->update($data);

        return $this->generate($contract->fresh());
    }

    /**
     * Hủy cả chuỗi: hủy các buổi chưa diễn ra và kết thúc hợp đồng.
     */
    public function cancelChain(RecurringContract $contract, User $admin, string $reason): int
    {
        $cancelled = $this->cancelFutureSessions($contract, $admin, $reason);
        $contract->update(['status' => 'ended']);

        return $cancelled;
    }

    private function cancelFutureSessions(RecurringContract $contract, User $admin, string $reason): int
    {
        $bookings = Booking::where('recurring_contract_id', $contract->id)
            ->whereIn('status', ['pending_payment', 'confirmed'])
            ->whereDate('booking_date', '>=', today())
            ->get();

        $cancelled = 0;
        foreach ($bookings as $booking) {
            $result = $this->bookingService->cancelBooking($booking, $admin, 'Lịch cố định: '.$reason);
            $cancelled += $result['success'] ? 1 : 0;
        }

        return $cancelled;
    }

    private function sessionExists(RecurringContract $contract, Carbon $date): bool
    {
        return Booking::where('recurring_contract_id', $contract->id)
            ->whereDate('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->exists();
    }
}
