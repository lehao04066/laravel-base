<?php

namespace App\Services;

use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Venue;
use App\Support\CourtTime;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class CourtSuggestionService
{
    public function __construct(private readonly CourtAvailabilityService $availability) {}

    /**
     * Tìm sân cùng loại trong bán kính 10 km và các giờ gần giờ khách chọn.
     * Khi thiếu tọa độ, chỉ tìm trong cùng quận và thành phố.
     */
    public function find(int $courtId, string $date, string $start): array
    {
        $source = Court::with('venue')->where('is_active', true)->findOrFail($courtId);
        abort_unless($source->venue?->isVisibleToCustomers(), 404);
        $origin = $source->venue;
        $requested = CourtTime::minutes($start);
        $hasCoordinates = $origin->latitude !== null && $origin->longitude !== null;
        $venues = collect([$origin]);

        if ($source->court_type_id !== null) {
            $query = Venue::visibleToCustomers()->whereKeyNot($origin->id)
                ->whereHas('courts', fn ($q) => $q->where('is_active', true)->where('court_type_id', $source->court_type_id));
            if ($hasCoordinates) {
                $lat = (float) $origin->latitude;
                $lon = (float) $origin->longitude;
                $query->whereNotNull('latitude')->whereNotNull('longitude')
                    ->orderByRaw('(latitude - ?) * (latitude - ?) + (longitude - ?) * (longitude - ?) * ?', [
                        $lat, $lat, $lon, $lon, cos(deg2rad($lat)) ** 2,
                    ]);
            } else {
                $query->where('city', $origin->city)->where('district', $origin->district)->orderBy('id');
            }
            $venues = $venues->concat($query->limit(12)->get()->filter(function ($venue) use ($origin, $hasCoordinates) {
                return ! $hasCoordinates || $this->distance($origin, $venue) <= 10;
            })->take(5));
        }

        $venues = EloquentCollection::make($venues->all());
        $venues->load([
            'operatingHours', 'holidays', 'pricingRules',
            'courts' => fn ($q) => $q->where('is_active', true)->where('court_type_id', $source->court_type_id),
            'courts.maintenanceWindows',
        ]);
        $courtIds = $venues->flatMap(fn ($venue) => $venue->courts->pluck('id'));
        $items = BookingItem::with('booking')->whereIn('court_id', $courtIds)
            ->whereHas('booking', function ($q) use ($date) {
                $day = Carbon::parse($date)->startOfDay();
                $q->where('booking_date', '>=', $day->copy()->subDay()->toDateTimeString())
                    ->where('booking_date', '<', $day->copy()->addDay()->toDateTimeString())->reservesCourt();
            })->get()->groupBy('court_id');

        $results = [];
        $duration = in_array((int) $origin->slot_duration_minutes, [30, 60], true)
            ? (int) $origin->slot_duration_minutes : 60;
        foreach ($venues as $venue) {
            $venueDuration = in_array((int) $venue->slot_duration_minutes, [30, 60], true)
                ? (int) $venue->slot_duration_minutes : 60;
            if ($venueDuration !== $duration || ($venue->maximum_advance_days !== null
                && Carbon::parse($date)->gt(Carbon::today()->addDays($venue->maximum_advance_days)))) {
                continue;
            }
            $minimum = max($duration, (int) ($venue->minimum_booking_minutes ?? $duration));
            $slotCount = (int) ceil($minimum / $duration);
            if ($slotCount * $duration > (float) config('booking.max_duration_hours', 4) * 60) {
                continue;
            }
            foreach ($venue->courts as $court) {
                $court->setRelation('venue', $venue);
                $court->setRelation('bookingItems', $items->get($court->id, collect()));
                $slots = $this->availability->getCourtSlots($court, $date)->values();
                foreach ($slots as $index => $slot) {
                    $delta = abs(CourtTime::minutes($slot['start_time']) - $requested);
                    if (! $slot['is_available'] || $delta > 120
                        || ($court->id === $source->id && $delta === 0)) {
                        continue;
                    }
                    $price = 0;
                    $lastEnd = $slot['start_time'];
                    for ($i = 0; $i < $slotCount; $i++) {
                        $part = $slots->get($index + $i);
                        if (! $part || ! $part['is_available'] || $part['start_time'] !== $lastEnd) {
                            continue 2;
                        }
                        $price += $part['price'];
                        $lastEnd = $part['end_time'];
                    }
                    $sameVenue = $venue->id === $origin->id;
                    $distance = $sameVenue ? 0.0 : ($hasCoordinates ? $this->distance($origin, $venue) : null);
                    $results[] = [
                        'venue_name' => $venue->name, 'court_name' => $court->name,
                        'date' => $date, 'start_time' => $slot['start_time'], 'end_time' => $lastEnd,
                        'display_time' => CourtTime::display($slot['start_time']).' - '.CourtTime::display($lastEnd),
                        'price' => round($price), 'distance_km' => $distance === null ? null : round($distance, 1),
                        'url' => route('venues.show', ['slug' => $venue->slug, 'date' => $date, 'suggest_court' => $court->id, 'suggest_start' => $slot['start_time']]).'#court-'.$court->id,
                        '_rank' => [$delta === 0 ? 0 : 1, $sameVenue ? 0 : 1, $delta, $distance ?? 10, $court->id],
                    ];
                }
            }
        }
        usort($results, fn ($a, $b) => $a['_rank'] <=> $b['_rank']);

        return array_map(function ($result) {
            unset($result['_rank']);
            return $result;
        }, array_slice($results, 0, 6));
    }

    private function distance(Venue $a, Venue $b): float
    {
        $lat1 = deg2rad((float) $a->latitude);
        $lat2 = deg2rad((float) $b->latitude);
        $dLat = $lat2 - $lat1;
        $dLon = deg2rad((float) $b->longitude - (float) $a->longitude);
        $h = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($h)));
    }
}
