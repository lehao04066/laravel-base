<?php

namespace App\Support;

use Carbon\Carbon;
use InvalidArgumentException;

/** Clock values for an operating day. Values above 24:00 represent the next day. */
final class CourtTime
{
    public static function minutes(string $time): int
    {
        if (! preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $time, $matches)) {
            throw new InvalidArgumentException('Giờ sân không hợp lệ.');
        }
        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];
        $seconds = (int) ($matches[3] ?? 0);
        if ($minutes > 59 || $seconds !== 0 || $hours > 47 || ($hours === 47 && $minutes > 59)) {
            throw new InvalidArgumentException('Giờ sân không hợp lệ.');
        }

        return $hours * 60 + $minutes;
    }

    public static function normalizeEnd(string $start, string $end): string
    {
        $startMinutes = self::minutes($start);
        $endMinutes = self::minutes($end);
        if ($endMinutes <= $startMinutes) {
            $endMinutes += 24 * 60;
        }

        return self::format($endMinutes);
    }

    public static function format(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $minute = $minutes % 60;

        return sprintf('%02d:%02d:00', $hours, $minute);
    }

    public static function at(string $date, string $time): Carbon
    {
        return Carbon::parse($date)->startOfDay()->addMinutes(self::minutes($time));
    }

    public static function display(string $time): string
    {
        $minutes = self::minutes($time);
        $day = intdiv($minutes, 24 * 60);
        $clockMinutes = $minutes % (24 * 60);
        $label = sprintf('%02d:%02d', intdiv($clockMinutes, 60), $clockMinutes % 60);

        return $day > 0 ? $label.' (+'.$day.' ngày)' : $label;
    }
}
