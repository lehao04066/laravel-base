<?php

namespace App\Services;

use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\VenueHoliday;
use App\Support\CourtTime;
use Carbon\Carbon;

class PricingService
{
    /**
     * Calculate price for a slot on a given court and date.
     */
    public function calculateSlotPrice(Court $court, string $date, string $startTime, string $endTime): array
    {
        // Calendar pages calculate dozens of slots. Load these shared inputs once
        // per venue instead of querying holidays and pricing rules for every slot.
        $venue = $court->relationLoaded('venue')
            ? $court->getRelation('venue')
            : $court->load('venue')->getRelation('venue');
        $venue->loadMissing(['holidays', 'pricingRules']);

        $startMinutes = CourtTime::minutes($startTime);
        $endMinutes = CourtTime::minutes($endTime);
        if ($endMinutes <= $startMinutes) {
            $endMinutes += 24 * 60;
        }

        if ($endMinutes <= 24 * 60) {
            return $this->calculateDayPrice($court, $date, CourtTime::format($startMinutes), CourtTime::format($endMinutes));
        }

        $firstDay = $this->calculateDayPrice($court, $date, CourtTime::format($startMinutes), '24:00:00');
        $nextDate = Carbon::parse($date)->addDay()->toDateString();
        $secondDay = $this->calculateDayPrice($court, $nextDate, '00:00:00', CourtTime::format($endMinutes - 24 * 60));
        $duration = $firstDay['duration_minutes'] + $secondDay['duration_minutes'];
        $amount = $firstDay['amount'] + $secondDay['amount'];

        return [
            'hourly_rate' => $duration ? round($amount * 60 / $duration, 2) : 0,
            'duration_minutes' => $duration,
            'amount' => round($amount, 2),
            'is_peak' => $firstDay['is_peak'] || $secondDay['is_peak'],
            'rule_name' => implode(' / ', array_unique(array_merge(explode(' / ', $firstDay['rule_name']), explode(' / ', $secondDay['rule_name'])))),
        ];
    }

    private function calculateDayPrice(Court $court, string $date, string $startTime, string $endTime): array
    {
        $venue = $court->venue;
        $isWeekend = Carbon::parse($date)->isWeekend();
        $isHoliday = $venue->relationLoaded('holidays')
            ? $venue->holidays->contains(fn ($holiday) => $holiday->holiday_date->toDateString() === $date)
            : VenueHoliday::query()
            ->where('venue_id', $venue->id)
            ->whereDate('holiday_date', $date)
            ->exists();

        $specificDayType = $isHoliday ? 'holiday' : ($isWeekend ? 'weekend' : 'weekday');
        $fallbackDayType = $isWeekend ? 'weekend' : 'weekday';
        $allowedDayTypes = $isHoliday
            ? ['holiday', $fallbackDayType, 'all']
            : [$specificDayType, 'all'];

        $startFormatted = strlen($startTime) === 5 ? $startTime.':00' : $startTime;
        $endFormatted = strlen($endTime) === 5 ? $endTime.':00' : $endTime;

        $rules = ($venue->relationLoaded('pricingRules')
            ? $venue->pricingRules
            : $venue->pricingRules()->whereIn('day_type', $allowedDayTypes)
                ->where('start_time', '<', $endFormatted)->where('end_time', '>', $startFormatted)->get())
            ->filter(fn ($rule) => in_array($rule->day_type, $allowedDayTypes, true)
                && ($rule->court_type_id === null || (int) $rule->court_type_id === (int) $court->court_type_id)
                && $rule->start_time < $endFormatted && $rule->end_time > $startFormatted)
            ->sortByDesc(fn ($rule) => $this->rulePriority($rule, $specificDayType, $court));
        $edges = collect([$startFormatted, $endFormatted]);
        foreach ($rules as $rule) {
            $edges->push(max($startFormatted, $rule->start_time), min($endFormatted, $rule->end_time));
        }
        $edges = $edges->unique()->sort()->values();
        $amount = 0;
        $minutes = 0;
        $isPeak = false;
        $names = [];
        for ($i = 1; $i < $edges->count(); $i++) {
            $from = $edges[$i - 1];
            $to = $edges[$i];
            $rule = $rules->first(fn ($candidate) => $candidate->start_time <= $from && $candidate->end_time >= $to);
            $segment = $this->dateTimeFor($date, $from)->diffInMinutes($this->dateTimeFor($date, $to));
            $amount += $segment * (float) ($rule?->price_per_hour ?? 150000) / 60;
            $minutes += $segment;
            $names[] = $rule?->name ?? 'Giá cơ bản';
            $isPeak = $isPeak || $rule?->is_peak;
        }

        return [
            'hourly_rate' => $minutes ? round($amount * 60 / $minutes, 2) : 0,
            'duration_minutes' => $minutes,
            'amount' => round($amount, 2),
            'is_peak' => $isPeak,
            'rule_name' => implode(' / ', array_unique($names)),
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

    private function dateTimeFor(string $date, string $time): Carbon
    {
        return CourtTime::at($date, $time);
    }
}
