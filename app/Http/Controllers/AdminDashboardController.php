<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $venueIds = $this->accessibleVenueIds();
        $totalBookingsCount = Booking::whereIn('venue_id', $venueIds)->count();
        $confirmedBookingsCount = Booking::whereIn('venue_id', $venueIds)->where('status', 'confirmed')->count();
        $collectedByVenue = DB::table('payment_transactions as payments')
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->whereIn('bookings.venue_id', $venueIds)->whereNull('bookings.deleted_at')
            ->where('payments.status', 'succeeded')->whereNotNull('payments.paid_at')
            ->select('bookings.venue_id', DB::raw('SUM(payments.amount) as amount'))
            ->groupBy('bookings.venue_id')->pluck('amount', 'bookings.venue_id');
        $refundedByVenue = DB::table('refunds')
            ->join('bookings', 'bookings.id', '=', 'refunds.booking_id')
            ->whereIn('bookings.venue_id', $venueIds)->whereNull('bookings.deleted_at')
            ->where('refunds.status', 'processed')
            ->select('bookings.venue_id', DB::raw('SUM(refunds.amount) as amount'))
            ->groupBy('bookings.venue_id')->pluck('amount', 'bookings.venue_id');
        $revenueByVenue = collect($venueIds)->mapWithKeys(fn ($venueId) => [
            $venueId => max(0, (float) ($collectedByVenue[$venueId] ?? 0) - (float) ($refundedByVenue[$venueId] ?? 0)),
        ]);
        $totalRevenue = $revenueByVenue->sum();
        $newCustomersCount = User::query()->where('role', 'client')->where('created_at', '>=', now()->subDays(30))
            ->when(! request()->user()->isSuperAdmin(), fn ($query) => $query->whereHas('bookings', fn ($bookings) => $bookings->whereIn('venue_id', $venueIds)))
            ->count();
        $venuesCount = Venue::whereIn('id', $venueIds)->count();
        $activeCourtsCount = Court::whereIn('venue_id', $venueIds)->where('is_active', true)->count();

        $recentBookings = Booking::whereIn('venue_id', $venueIds)
            ->with(['user', 'venue', 'items.court'])
            ->latest()
            ->take(8)
            ->get();

        $venues = Venue::whereIn('id', $venueIds)->withCount('courts')->get();
        $venues->each(fn (Venue $venue) => $venue->setAttribute('paid_revenue', $revenueByVenue[$venue->id] ?? 0));

        return view('admin.dashboard', compact(
            'totalBookingsCount',
            'confirmedBookingsCount',
            'totalRevenue',
            'newCustomersCount',
            'venuesCount',
            'activeCourtsCount',
            'recentBookings',
            'venues'
        ));
    }
}
