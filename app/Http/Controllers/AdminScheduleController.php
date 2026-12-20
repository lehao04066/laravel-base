<?php

namespace App\Http\Controllers;

use App\Models\BookingItem;
use App\Support\CourtTime;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminScheduleController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['date' => 'nullable|date_format:Y-m-d', 'period' => 'nullable|in:day,week']);
        $weekly = $request->query('period') === 'week';
        $venues = $this->accessibleVenues()->orderBy('name')->get();
        $venue = $venues->firstWhere('id', $request->integer('venue_id')) ?? $venues->first();
        $date = Carbon::parse($request->query('date', today()->toDateString()))->startOfDay();
        $firstDay = $weekly ? $date->copy()->startOfWeek(Carbon::MONDAY) : $date->copy();
        $days = collect(range(0, $weekly ? 6 : 0))->map(fn ($offset) => $firstDay->copy()->addDays($offset));
        $warningMinutes = (int) config('booking.end_warning_minutes', 10);

        $courts = collect();
        $hours = [];
        $alerts = collect();

        if ($venue) {
            $this->authorizeVenue($venue->id);
            $courts = $venue->courts()->orderBy('court_number')->get();
            $closeHour = (int) substr($venue->closing_time ?? '23:00', 0, 2);
            $openHour = (int) substr($venue->opening_time ?? '06:00', 0, 2);
            if ($closeHour <= $openHour) {
                $closeHour = $closeHour === 0 ? 24 : $closeHour + 24;
            }
            $hours = range($openHour, $closeHour - 1);

            $items = BookingItem::with(['booking.user', 'booking.parentBooking', 'court'])
                ->whereIn('court_id', $courts->pluck('id'))
                ->whereHas('booking', function ($query) use ($firstDay, $days) {
                    $query->where('booking_date', '>=', $firstDay->copy()->subDay()->startOfDay()->toDateTimeString())
                        ->where('booking_date', '<', $days->last()->copy()->addDay()->startOfDay()->toDateTimeString())
                        ->whereIn('status', ['pending_payment', 'confirmed', 'checked_in', 'completed']);
                })
                ->get();

            // Consecutive slots and extensions share the same original playing session.
            $sessions = $items->groupBy(fn ($item) => ($item->booking->parent_booking_id ?? $item->booking_id)
                .'-'.($item->booking->extension_source_court_id ?? $item->court_id));
            foreach ($sessions as $sessionItems) {
                $lastEnd = $sessionItems->max('end_time');
                foreach ($sessionItems as $item) {
                    $item->setAttribute('state', $this->itemState($item, $item->booking->booking_date, $warningMinutes, $lastEnd));
                }
            }

            $scheduleGrid = [];
            foreach ($items as $item) {
                $bookingDate = $item->booking->booking_date->toDateString();
                $itemStart = CourtTime::at($bookingDate, (string) $item->start_time);
                $itemEnd = CourtTime::at($bookingDate, (string) $item->end_time);

                foreach ($days as $day) {
                    foreach ($hours as $hour) {
                        $cellStart = $day->copy()->startOfDay()->addHours($hour);
                        $cellEnd = $cellStart->copy()->addHour();
                        if ($itemStart->lt($cellEnd) && $itemEnd->gt($cellStart)) {
                            $scheduleGrid[$day->toDateString()][$item->court_id][$hour][] = $item;
                        }
                    }
                }
            }
            $alerts = $items->whereIn('state', ['ending_soon', 'overdue'])->values();
        } else {
            $scheduleGrid = [];
        }

        return view('admin.schedule', compact('venues', 'venue', 'date', 'courts', 'hours', 'alerts', 'warningMinutes', 'days', 'weekly', 'scheduleGrid'));
    }

    /**
     * Trạng thái hiển thị của một khung giờ trên lưới lịch.
     */
    private function itemState(BookingItem $item, Carbon $date, int $warningMinutes, string $lastEnd): string
    {
        $now = now();
        $start = CourtTime::at($date->toDateString(), (string) $item->start_time);
        $end = CourtTime::at($date->toDateString(), (string) $item->end_time);
        $status = $item->booking->status;

        $playing = $status === 'checked_in' || ($status === 'confirmed' && $item->booking->parentBooking?->status === 'checked_in');
        if ($playing && $now->gte($end)) {
            return $item->end_time === $lastEnd ? 'overdue' : 'done';
        }
        if ($playing && $now->gte($start) && $now->lt($end)) {
            $sessionEnd = CourtTime::at($date->toDateString(), $lastEnd);
            return $now->diffInMinutes($sessionEnd) <= $warningMinutes ? 'ending_soon' : 'playing';
        }

        return $status === 'completed' ? 'done' : 'booked';
    }
}
