<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\CourtMaintenance;
use App\Models\Venue;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Doanh thu theo ngày hoặc tháng, chỉ tính các đơn đã thanh toán đủ và không bị hủy.
     */
    public function revenue(array $venueIds, Carbon $from, Carbon $to, string $group = 'day'): Collection
    {
        $format = $group === 'month' ? 'm/Y' : 'd/m/Y';

        return $this->paidBookings($venueIds, $from, $to)
            ->groupBy(fn (Booking $booking) => $booking->booking_date->format($format))
            ->map(fn (Collection $bookings, string $period) => [
                'period' => $period,
                'bookings' => $bookings->count(),
                'revenue' => (float) $bookings->sum('final_amount'),
            ])
            ->values();
    }

    /**
     * Doanh thu theo sân con: tiền của mỗi đơn được chia theo tỷ lệ tiền từng khung giờ.
     */
    public function revenueByCourt(array $venueIds, Carbon $from, Carbon $to): Collection
    {
        $rows = [];

        foreach ($this->paidBookings($venueIds, $from, $to) as $booking) {
            $itemsTotal = (float) $booking->items->sum('amount');

            foreach ($booking->items as $item) {
                $share = $itemsTotal > 0 ? (float) $item->amount / $itemsTotal : 1 / $booking->items->count();
                $rows[$item->court_id] ??= ['court' => $item->court->name, 'venue' => $booking->venue->name, 'revenue' => 0.0];
                $rows[$item->court_id]['revenue'] += round((float) $booking->final_amount * $share, 2);
            }
        }

        return collect($rows)->sortByDesc('revenue')->values();
    }

    /**
     * Tỷ lệ lấp đầy theo khung giờ và theo sân. Giờ bảo trì không tính vào giờ khả dụng.
     *
     * @return array{by_hour: Collection, by_court: Collection}
     */
    public function occupancy(Venue $venue, Carbon $from, Carbon $to): array
    {
        $courts = $venue->courts()->where('is_active', true)->orderBy('court_number')->get();
        $openHour = (int) substr($venue->opening_time ?? '06:00', 0, 2);
        $closeHour = (int) substr($venue->closing_time ?? '23:00', 0, 2);

        $items = BookingItem::with('booking')
            ->whereIn('court_id', $courts->pluck('id'))
            ->whereHas('booking', fn ($query) => $query
                ->whereDate('booking_date', '>=', $from)
                ->whereDate('booking_date', '<=', $to)
                ->whereIn('status', ['confirmed', 'checked_in', 'completed']))
            ->get();
        $maintenances = CourtMaintenance::whereIn('court_id', $courts->pluck('id'))
            ->where('status', '!=', 'cancelled')
            ->where('start_datetime', '<', $to->copy()->endOfDay())
            ->where('end_datetime', '>', $from->copy()->startOfDay())
            ->get();

        $byHour = [];
        $byCourt = [];

        foreach (CarbonPeriod::create($from, $to) as $day) {
            foreach ($courts as $court) {
                $courtItems = $items->where('court_id', $court->id)
                    ->filter(fn ($item) => $item->booking->booking_date->isSameDay($day));
                $courtMaintenances = $maintenances->where('court_id', $court->id);

                for ($hour = $openHour; $hour < $closeHour; $hour++) {
                    $slotStart = $day->copy()->setTime($hour, 0);
                    $slotEnd = $slotStart->copy()->addHour();

                    $maintenanceMinutes = $courtMaintenances->sum(fn ($maintenance) => $this->overlapMinutes($slotStart, $slotEnd, $maintenance->start_datetime, $maintenance->end_datetime));
                    $available = max(0, 60 - $maintenanceMinutes);
                    $booked = min($available, $courtItems->sum(fn ($item) => $this->overlapMinutes(
                        $slotStart,
                        $slotEnd,
                        $day->copy()->setTimeFromTimeString($item->start_time),
                        $day->copy()->setTimeFromTimeString($item->end_time)
                    )));

                    $hourLabel = sprintf('%02d:00', $hour);
                    $byHour[$hourLabel]['available'] = ($byHour[$hourLabel]['available'] ?? 0) + $available;
                    $byHour[$hourLabel]['booked'] = ($byHour[$hourLabel]['booked'] ?? 0) + $booked;
                    $byCourt[$court->name]['available'] = ($byCourt[$court->name]['available'] ?? 0) + $available;
                    $byCourt[$court->name]['booked'] = ($byCourt[$court->name]['booked'] ?? 0) + $booked;
                }
            }
        }

        return [
            'by_hour' => $this->withRate($byHour, 'hour'),
            'by_court' => $this->withRate($byCourt, 'court'),
        ];
    }

    private function paidBookings(array $venueIds, Carbon $from, Carbon $to): Collection
    {
        return Booking::with(['items.court', 'venue'])
            ->whereIn('venue_id', $venueIds)
            ->where('payment_status', 'paid')
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->whereDate('booking_date', '>=', $from)
            ->whereDate('booking_date', '<=', $to)
            ->orderBy('booking_date')
            ->get();
    }

    private function overlapMinutes(Carbon $start, Carbon $end, Carbon $otherStart, Carbon $otherEnd): int
    {
        $overlapStart = $start->max($otherStart);
        $overlapEnd = $end->min($otherEnd);

        return $overlapEnd->gt($overlapStart) ? (int) $overlapStart->diffInMinutes($overlapEnd) : 0;
    }

    private function withRate(array $rows, string $labelKey): Collection
    {
        return collect($rows)->map(fn (array $row, string $label) => [
            $labelKey => $label,
            'available_minutes' => $row['available'],
            'booked_minutes' => $row['booked'],
            'rate' => $row['available'] > 0 ? round($row['booked'] / $row['available'] * 100, 1) : 0.0,
        ])->values();
    }
}
