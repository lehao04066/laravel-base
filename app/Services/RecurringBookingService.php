<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\RecurringContract;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Exception;
use App\Services\CourtAvailabilityService;

/**
 * Sinh và quản lý các buổi (đơn đặt sân) của một hợp đồng lịch cố định.
 */
class RecurringBookingService
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly CourtAvailabilityService $availabilityService
    ) {}

    /**
     * Build a preview without creating a contract or booking. Conflicting
     * dates are returned so the customer can confirm knowingly.
     */
    public function preview(Venue $venue, Court $court, array $data): array
    {
        $occurrences = [];
        $conflicts = [];
        $dates = $this->occurrenceDates($data);

        foreach ($dates as $date) {
            $available = $this->availabilityService->isSlotAvailable(
                $court->id,
                $date->toDateString(),
                $data['start_time'],
                $data['end_time']
            );
            $item = [
                'date' => $date->toDateString(),
                'label' => $date->format('d/m/Y'),
                'available' => $available,
            ];
            $occurrences[] = $item;
            if (! $available) {
                $conflicts[] = $item;
            }
        }

        return compact('occurrences', 'conflicts');
    }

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
        $created = 0;
        $skipped = [];

        foreach ($this->occurrenceDates([
            'frequency' => $contract->frequency ?: 'weekly',
            'day_of_week' => $contract->day_of_week,
            'day_of_month' => $contract->day_of_month,
            'start_date' => max($contract->start_date->toDateString(), today()->toDateString()),
            'end_date' => $contract->end_date?->toDateString(),
            'start_time' => $contract->start_time,
            'end_time' => $contract->end_time,
        ], $weeks) as $date) {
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

    /** @return array<int, Carbon> */
    private function occurrenceDates(array $data, int $weeks = 8): array
    {
        $frequency = $data['frequency'] ?? 'weekly';
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = ! empty($data['end_date'])
            ? Carbon::parse($data['end_date'])->startOfDay()
            : ($frequency === 'monthly' ? $start->copy()->addMonths(8) : $start->copy()->addWeeks($weeks));
        $dates = [];

        if ($frequency === 'monthly') {
            $dayOfMonth = max(1, min(31, (int) ($data['day_of_month'] ?? $start->day)));
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $date = $cursor->copy()->day(min($dayOfMonth, $cursor->daysInMonth));
                if ($date->gte($start) && $date->lte($end)) {
                    $dates[] = $date;
                }
                $cursor->addMonthNoOverflow()->startOfMonth();
            }

            return $dates;
        }

        $dayOfWeek = (int) ($data['day_of_week'] ?? 1);
        while ($start->dayOfWeek !== $dayOfWeek) {
            $start->addDay();
        }
        for ($date = $start; $date->lte($end); $date->addWeek()) {
            $dates[] = $date->copy();
        }

        return $dates;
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
