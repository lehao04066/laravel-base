<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Venue;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $venueIds = $this->accessibleVenueIds();
        $totalBookingsCount = Booking::whereIn('venue_id', $venueIds)->count();
        $confirmedBookingsCount = Booking::whereIn('venue_id', $venueIds)->where('status', 'confirmed')->count();
        $totalRevenue = Booking::whereIn('venue_id', $venueIds)->where('status', 'confirmed')->sum('final_amount');
        $venuesCount = Venue::whereIn('id', $venueIds)->count();
        $activeCourtsCount = Court::whereIn('venue_id', $venueIds)->where('is_active', true)->count();

        $recentBookings = Booking::whereIn('venue_id', $venueIds)
            ->with(['user', 'venue', 'items.court'])
            ->latest()
            ->take(8)
            ->get();

        $venues = Venue::whereIn('id', $venueIds)->withCount('courts')->get();

        return view('admin.dashboard', compact(
            'totalBookingsCount',
            'confirmedBookingsCount',
            'totalRevenue',
            'venuesCount',
            'activeCourtsCount',
            'recentBookings',
            'venues'
        ));
    }
}
