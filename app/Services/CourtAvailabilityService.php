<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Court;
use App\Models\CourtMaintenance;
use App\Models\OperatingHour;
use App\Support\CourtTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CourtAvailabilityService
{
    /**
     * Check if a specific time slot is available on a court on a given date.
     */
    public function isSlotAvailable(int $courtId, string $date, string $startTime, string $endTime, ?int $excludeBookingId = null, bool $allowStartAtNow = false): bool
    {
        $court = Court::with('venue')->find($courtId);
        if (! $court || ! $court->is_active || ! $court->venue || ! $court->venue->isVisibleToCustomers()) {
            return false;
        }
        $venue = $court->venue;

        // Standardize time formats (e.g., "08:00" to "08:00:00")
        $startFormatted = strlen($startTime) === 5 ? $startTime.':00' : $startTime;
        $endFormatted = strlen($endTime) === 5 ? $endTime.':00' : $endTime;
        if (CourtTime::minutes($endFormatted) <= CourtTime::minutes($startFormatted)) {
            $endFormatted = CourtTime::normalizeEnd($startFormatted, $endFormatted);
        }

        // Online bookings must start in the future. Staff walk-ins can use an
        // in-progress slot as long as its end time has not passed.
        $slotStartDatetime = CourtTime::at($date, $startFormatted);
        $slotEndDatetime = CourtTime::at($date, $endFormatted);
        $now = Carbon::now();
        if ($allowStartAtNow ? $slotEndDatetime->lte($now) : $slotStartDatetime->lte($now)) {
            return false;
        }

        // Verify operating hours
        $dayOfWeek = Carbon::parse($date)->dayOfWeek;
        $operatingHour = $venue->relationLoaded('operatingHours')
            ? $venue->operatingHours->firstWhere('day_of_week', $dayOfWeek)
            : OperatingHour::where('venue_id', $court->venue_id)
                ->where('day_of_week', $dayOfWeek)
                ->first();

        $venueOpen = $operatingHour ? $operatingHour->open_time : ($court->venue->opening_time ?? '06:00:00');
        $venueClose = $operatingHour ? $operatingHour->close_time : ($court->venue->closing_time ?? '23:00:00');
        $openMinutes = CourtTime::minutes((string) $venueOpen);
        $closeMinutes = CourtTime::minutes((string) $venueClose);
        if ($closeMinutes <= $openMinutes) {
            $closeMinutes = $closeMinutes === 0 ? 24 * 60 : $closeMinutes + 24 * 60;
        }

        if ($operatingHour && $operatingHour->is_closed) {
            return false;
        }

        if (CourtTime::minutes($startFormatted) < $openMinutes || CourtTime::minutes($endFormatted) > $closeMinutes) {
            return false;
        }

        $hasMaintenance = CourtMaintenance::query()
            ->where('court_id', $courtId)
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->where('start_datetime', '<', $slotEndDatetime)
            ->where('end_datetime', '>', $slotStartDatetime)
            ->exists();

        if ($hasMaintenance) {
            return false;
        }

        return ! $this->hasReservation($courtId, $date, $startFormatted, $endFormatted, $excludeBookingId);
    }

    private function hasReservation(int $courtId, string $date, string $start, string $end, ?int $excludeBookingId): bool
    {
        $query = Booking::query()
            ->select(['bookings.id', 'bookings.booking_date', 'booking_items.start_time', 'booking_items.end_time'])
            ->join('booking_items', 'booking_items.booking_id', '=', 'bookings.id')
            ->where('booking_items.court_id', $courtId)
            ->whereDate('bookings.booking_date', '>=', Carbon::parse($date)->subDay()->toDateString())
            ->whereDate('bookings.booking_date', '<=', Carbon::parse($date)->addDay()->toDateString())
            ->when($excludeBookingId, fn ($query) => $query->where('bookings.id', '!=', $excludeBookingId))
            ->reservesCourt();
        if ($query->getConnection()->transactionLevel() > 0) {
            // See reservations committed while waiting for the court row under InnoDB REPEATABLE READ.
            $items = $query->sharedLock()->get();
        } else {
            $items = $query->get();
        }

        $requestedStart = CourtTime::at($date, $start);
        $requestedEnd = CourtTime::at($date, $end);

        return $items->contains(function ($item) use ($requestedStart, $requestedEnd): bool {
            $existingStart = CourtTime::at((string) $item->booking_date, (string) $item->start_time);
            $existingEnd = CourtTime::at((string) $item->booking_date, (string) $item->end_time);

            return $existingStart->lt($requestedEnd) && $existingEnd->gt($requestedStart);
        });
    }

    /**
     * Lock every court in a booking and verify its reserved slots still have no
     * overlapping active booking. Call this from inside a database transaction.
     */
    public function lockBookingCourtsAndCheckAvailability(Booking $booking): bool
    {
        $items = $booking->items()->orderBy('court_id')->orderBy('start_time')->get();
        if ($items->isEmpty()) {
            return false;
        }

        $courtIds = $items->pluck('court_id')->unique()->sort()->values();
        foreach ($courtIds as $courtId) {
            if (! Court::whereKey($courtId)->lockForUpdate()->exists()) {
                return false;
            }
        }

        foreach ($items as $item) {
            if (! $this->isSlotAvailable(
                (int) $item->court_id,
                $booking->booking_date->toDateString(),
                (string) $item->start_time,
                (string) $item->end_time,
                (int) $booking->id
            )) {
                return false;
            }
        }

        return true;
    }

    /**
     * Lock every court in a booking and reject it if another active booking
     * overlaps any of its slots. Unlike the booking-time availability check,
     * this deliberately does not reject a slot just because it has started;
     * customers may pay at check-in or during play.
     * Call from inside a database transaction.
     */
    public function lockBookingCourtsAndCheckConflicts(Booking $booking): bool
    {
        $items = $booking->items()->orderBy('court_id')->orderBy('start_time')->get();
        if ($items->isEmpty()) {
            return false;
        }

        $courtIds = $items->pluck('court_id')->unique()->sort()->values();
        foreach ($courtIds as $courtId) {
            if (! Court::whereKey($courtId)->lockForUpdate()->exists()) {
                return false;
            }
        }

        foreach ($items as $item) {
            $hasConflict = $this->hasReservation($item->court_id, $booking->booking_date->toDateString(), $item->start_time, $item->end_time, $booking->id);

            if ($hasConflict) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get configured booking slots for a court on a date with availability status and pricing.
     */
    public function getCourtSlots(Court $court, string $date, ?PricingService $pricingService = null): Collection
    {
        $pricingService = $pricingService ?? app(PricingService::class);
        $venue = $court->venue;

        $dayOfWeek = Carbon::parse($date)->dayOfWeek;
        $operatingHour = $venue->relationLoaded('operatingHours')
            ? $venue->operatingHours->firstWhere('day_of_week', $dayOfWeek)
            : OperatingHour::where('venue_id', $court->venue_id)
                ->where('day_of_week', $dayOfWeek)
                ->first();

        $openTimeStr = $operatingHour ? $operatingHour->open_time : ($venue->opening_time ?? '06:00:00');
        $closeTimeStr = $operatingHour ? $operatingHour->close_time : ($venue->closing_time ?? '23:00:00');
        $isDayClosed = $operatingHour ? $operatingHour->is_closed : false;

        $openMinutes = CourtTime::minutes((string) $openTimeStr);
        $closeMinutes = CourtTime::minutes((string) $closeTimeStr);
        if ($closeMinutes <= $openMinutes) {
            $closeMinutes = $closeMinutes === 0 ? 24 * 60 : $closeMinutes + 24 * 60;
        }
        $openTime = Carbon::parse($date)->startOfDay()->addMinutes($openMinutes);
        $closeTime = Carbon::parse($date)->startOfDay()->addMinutes($closeMinutes);

        // Load active booking items on this court for the specified date
        $bookedItems = $court->relationLoaded('bookingItems')
            ? $court->bookingItems
            : BookingItem::where('court_id', $court->id)
                ->whereHas('booking', function ($q) use ($date) {
                    $requestedDay = Carbon::parse($date)->startOfDay();
                    $q->where('booking_date', '>=', $requestedDay->copy()->subDay()->toDateTimeString())
                        ->where('booking_date', '<', $requestedDay->copy()->addDay()->toDateTimeString())
                        ->reservesCourt();
                })
                ->with('booking')
                ->get();

        $maintenanceWindows = $court->relationLoaded('maintenanceWindows')
            ? $court->maintenanceWindows
            : CourtMaintenance::query()
                ->where('court_id', $court->id)
                ->whereIn('status', ['scheduled', 'in_progress'])
                ->get();

        $slots = collect();
        if ($isDayClosed || ! $court->is_active || ! $venue->isVisibleToCustomers()) {
            return $slots;
        }

        $now = Carbon::now();
        $current = $openTime->copy();
        $configuredSlotDuration = (int) ($venue->slot_duration_minutes ?? 60);
        $slotDurationMinutes = in_array($configuredSlotDuration, [30, 60], true)
            ? $configuredSlotDuration
            : 60;

        // A venue day cannot contain more than 48 half-hour slots. Bound the
        // loop so malformed clock values or a date-library edge case cannot
        // grow the response indefinitely and exhaust PHP memory.
        $maximumSlotsPerDay = intdiv(24 * 60, $slotDurationMinutes);
        for ($slotIndex = 0; $slotIndex < $maximumSlotsPerDay; $slotIndex++) {
            $next = $current->copy()->addMinutes($slotDurationMinutes);
            if (! $next->gt($current) || ! $next->lte($closeTime)) {
                break;
            }

            $slotStartMinutes = $openMinutes + $slotIndex * $slotDurationMinutes;
            $slotEndMinutes = $slotStartMinutes + $slotDurationMinutes;
            $slotStart = CourtTime::format($slotStartMinutes);
            $slotEnd = CourtTime::format($slotEndMinutes);
            $displayTime = CourtTime::display($slotStart).' - '.CourtTime::display($slotEnd);

            $slotStartDatetime = CourtTime::at($date, $slotStart);
            $slotEndDatetime = CourtTime::at($date, $slotEnd);
            $isPast = $slotStartDatetime->lte($now);

            $maintenance = $maintenanceWindows->first(function ($window) use ($slotStartDatetime, $slotEndDatetime) {
                return in_array($window->status, ['scheduled', 'in_progress'], true)
                    && $window->start_datetime < $slotEndDatetime
                    && $window->end_datetime > $slotStartDatetime;
            });

            // Check if booked (overlapping intervals)
            $overlappingItems = $bookedItems->filter(function ($item) use ($date, $slotStartDatetime, $slotEndDatetime) {
                $bookingDate = $item->booking?->booking_date?->toDateString();
                if (! $bookingDate) {
                    return false;
                }
                $itemStart = CourtTime::at($bookingDate, (string) $item->start_time);
                $itemEnd = CourtTime::at($bookingDate, (string) $item->end_time);

                return $itemStart->lt($slotEndDatetime) && $itemEnd->gt($slotStartDatetime);
            });
            $isBooked = $overlappingItems->isNotEmpty();
            $isHeld = $isBooked && ! $overlappingItems->contains(
                fn ($item) => $item->booking?->status !== 'pending_payment'
            );

            $pricing = $pricingService->calculateSlotPrice($court, $date, $slotStart, $slotEnd);
            $price = $pricing['amount'];

            $status = 'available';
            if ($isPast) {
                $status = 'past';
            } elseif ($maintenance) {
                $status = 'maintenance';
            } elseif ($isBooked) {
                $status = $isHeld ? 'held' : 'booked';
            }

            $slots->push([
                'court_id' => $court->id,
                'court_name' => $court->name,
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'display_time' => $displayTime,
                'price' => $price,
                'formatted_price' => number_format($price, 0, ',', '.').'đ',
                'is_peak' => $pricing['is_peak'],
                'status' => $status,
                'maintenance_title' => $maintenance?->title,
                'is_available' => ($status === 'available'),
            ]);

            $current = $next;
        }

        return $slots;
    }

    private function dateTimeFor(string $date, string $time): Carbon
    {
        return CourtTime::at($date, $time);
    }
}
