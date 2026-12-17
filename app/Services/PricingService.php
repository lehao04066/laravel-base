<?php

namespace App\Services;

use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\VenueHoliday;
use Carbon\Carbon;

class PricingService
{
    /**
     * Calculate price for a slot on a given court and date.
     */
    public function calculateSlotPrice(Court $court, string $date, string $startTime, string $endTime): array
    {
        $venue = $court->venue;
        $isWeekend = Carbon::parse($date)->isWeekend();
        $isHoliday = VenueHoliday::query()
            ->where('venue_id', $venue->id)
            ->whereDate('holiday_date', $date)
            ->exists();

        $specificDayType = $isHoliday ? 'holiday' : ($isWeekend ? 'weekend' : 'weekday');
        $fallbackDayType = $isWeekend ? 'weekend' : 'weekday';
        $allowedDayTypes = $isHoliday
            ? ['holiday', $fallbackDayType, 'all']
            : [$specificDayType, 'all'];

        $startFormatted = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $endFormatted = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        if ($venue->relationLoaded('pricingRules')) {
            $pricingRule = $venue->pricingRules
                ->filter(fn ($rule) =>
                    ($rule->court_type_id === null || (int) $rule->court_type_id === (int) $court->court_type_id)
                    && in_array($rule->day_type, $allowedDayTypes, true)
                    && $rule->start_time <= $startFormatted
                    && $rule->end_time >= $endFormatted
                )
                ->sortByDesc(fn ($rule) => $this->rulePriority($rule, $specificDayType, $court))
                ->first();
        } else {
            $pricingRule = CourtPricingRule::where('venue_id', $venue->id)
                ->where(function ($q) use ($court) {
                    $q->whereNull('court_type_id')
                      ->orWhere('court_type_id', $court->court_type_id);
                })
                ->where(function ($q) use ($allowedDayTypes) {
                    $q->whereIn('day_type', $allowedDayTypes);
                })
                ->where('start_time', '<=', $startFormatted)
                ->where('end_time', '>=', $endFormatted)
                ->get()
                ->sortByDesc(fn ($rule) => $this->rulePriority($rule, $specificDayType, $court))
                ->first();
        }

        $hourlyRate = $pricingRule ? (float)$pricingRule->price_per_hour : 150000.00;
        $isPeak = $pricingRule ? (bool)$pricingRule->is_peak : false;

        $durationMinutes = Carbon::parse($startFormatted)->diffInMinutes(Carbon::parse($endFormatted));
        $durationHours = $durationMinutes / 60.0;
        $amount = $hourlyRate * $durationHours;

        return [
            'hourly_rate' => $hourlyRate,
            'duration_minutes' => $durationMinutes,
            'amount' => $amount,
            'is_peak' => $isPeak,
            'rule_name' => $pricingRule ? $pricingRule->name : 'Giá cơ bản',
        ];
    }

    private function rulePriority(CourtPricingRule $rule, string $specificDayType, Court $court): int
    {
        $dayPriority = match ($rule->day_type) {
            $specificDayType => 300,
            'weekend', 'weekday' => 200,
            default => 100,
        };
        $courtPriority = $rule->court_type_id !== null
            && (int) $rule->court_type_id === (int) $court->court_type_id
            ? 20
            : 0;

        return $dayPriority + $courtPriority + ((bool) $rule->is_peak ? 1 : 0);
    }
}
