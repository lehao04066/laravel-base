<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Venue;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OwnerDashboardController extends Controller
{
    public function index(): View
    {
        $venueIds = Venue::where('owner_id', Auth::id())->pluck('id');
        $venues = Venue::whereIn('id', $venueIds)->withCount('courts')->orderBy('name')->get();
        $bookings = Booking::whereIn('venue_id', $venueIds);

        $stats = [
            'venues' => $venues->count(),
            'courts' => Court::whereIn('venue_id', $venueIds)->where('is_active', true)->count(),
            'bookings' => (clone $bookings)->count(),
            'today' => (clone $bookings)->whereDate('booking_date', today())->count(),
            'revenue' => (clone $bookings)->where('payment_status', 'paid')->sum('final_amount'),
        ];

        $recentBookings = (clone $bookings)
            ->with(['user', 'venue'])
            ->latest()
            ->take(8)
            ->get();

        return view('owner.dashboard', compact('venues', 'stats', 'recentBookings'));
    }
}
