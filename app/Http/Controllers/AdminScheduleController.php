<?php

namespace App\Http\Controllers;

use App\Models\BookingItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminScheduleController extends Controller
{
    public function index(Request $request)
    {
        $venues = $this->accessibleVenues()->orderBy('name')->get();
        $venue = $venues->firstWhere('id', $request->integer('venue_id')) ?? $venues->first();
        $date = Carbon::parse($request->query('date', today()->toDateString()))->startOfDay();
        $warningMinutes = (int) config('booking.end_warning_minutes', 10);

        $courts = collect();
        $hours = [];
        $alerts = collect();

        if ($venue) {
            $this->authorizeVenue($venue->id);
            $courts = $venue->courts()->orderBy('court_number')->get();
            $hours = range((int) substr($venue->opening_time ?? '06:00', 0, 2), (int) substr($venue->closing_time ?? '23:00', 0, 2) - 1);

            $items = BookingItem::with(['booking.user', 'court'])
                ->whereIn('court_id', $courts->pluck('id'))
                ->whereHas('booking', fn ($query) => $query
                    ->whereDate('booking_date', $date)
                    ->whereIn('status', ['pending_payment', 'confirmed', 'checked_in', 'completed']))
                ->get()
                ->each(fn (BookingItem $item) => $item->setAttribute('state', $this->itemState($item, $date, $warningMinutes)));

            $courts->each(fn ($court) => $court->setRelation('scheduleItems', $items->where('court_id', $court->id)->values()));
            $alerts = $items->whereIn('state', ['ending_soon', 'overdue'])->values();
        }

        return view('admin.schedule', compact('venues', 'venue', 'date', 'courts', 'hours', 'alerts', 'warningMinutes'));
    }

    /**
     * Trạng thái hiển thị của một khung giờ trên lưới lịch.
     */
    private function itemState(BookingItem $item, Carbon $date, int $warningMinutes): string
    {
        $now = now();
        $start = $date->copy()->setTimeFromTimeString($item->start_time);
        $end = $date->copy()->setTimeFromTimeString($item->end_time);
        $status = $item->booking->status;

        if ($status === 'checked_in' && $now->gte($end)) {
            return 'overdue';
        }

        if (in_array($status, ['confirmed', 'checked_in'], true) && $now->gte($start) && $now->lt($end)) {
            return $now->diffInMinutes($end) <= $warningMinutes ? 'ending_soon' : 'playing';
        }

        return $status === 'completed' ? 'done' : 'booked';
    }
}
