<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OwnerDashboardController extends Controller
{
    public function index(): View
    {
        $venueIds = Venue::where('owner_id', Auth::id())->pluck('id');
        $venues = Venue::whereIn('id', $venueIds)->withCount('courts')->orderBy('name')->get();
        $bookings = Booking::whereIn('venue_id', $venueIds)->where('status', '!=', 'cancelled');
        $todayBookings = (clone $bookings)->with('items')->whereDate('booking_date', today())->get();
        $paidBookings = (clone $bookings)->where('payment_status', 'paid');
        $peakStart = 18 * 60;
        $peakEnd = 21 * 60;
        $peakBookedMinutes = 0;

        foreach ($todayBookings as $booking) {
            foreach ($booking->items as $item) {
                $start = Carbon::parse($item->start_time)->hour * 60 + Carbon::parse($item->start_time)->minute;
                $end = Carbon::parse($item->end_time)->hour * 60 + Carbon::parse($item->end_time)->minute;
                $peakBookedMinutes += max(0, min($end, $peakEnd) - max($start, $peakStart));
            }
        }

        $peakCapacityMinutes = $venues->sum('courts_count') * ($peakEnd - $peakStart);
        $peakOccupancy = $peakCapacityMinutes > 0
            ? round(min(100, ($peakBookedMinutes / $peakCapacityMinutes) * 100), 1)
            : 0;

        $todayRevenueByVenue = $todayBookings->where('payment_status', 'paid')
            ->groupBy('venue_id')
            ->map(fn ($venueBookings) => $venueBookings->sum('final_amount'));

        $revenueByVenue = $venues->map(fn ($venue) => [
            'name' => $venue->name,
            'bookings' => $todayBookings->where('venue_id', $venue->id)->count(),
            'revenue' => (float) ($todayRevenueByVenue[$venue->id] ?? 0),
        ])->sortByDesc('revenue')->values();

        $stats = [
            'venues' => $venues->count(),
            'courts' => Court::whereIn('venue_id', $venueIds)->where('is_active', true)->count(),
            'bookings' => (clone $bookings)->count(),
            'today' => (clone $bookings)->whereDate('booking_date', today())->count(),
            'revenue' => $paidBookings->sum('final_amount'),
            'today_revenue' => $todayBookings->where('payment_status', 'paid')->sum('final_amount'),
            'month_revenue' => (clone $paidBookings)->whereBetween('booking_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('final_amount'),
            'peak_occupancy' => $peakOccupancy,
            'peak_window' => '18:00 - 21:00',
        ];

        $recentBookings = (clone $bookings)
            ->with(['user', 'venue'])
            ->latest()
            ->take(8)
            ->get();

        return view('owner.dashboard', compact('venues', 'stats', 'recentBookings', 'revenueByVenue'));
    }
}
