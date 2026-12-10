<?php

namespace App\Http\Controllers;

use App\Models\Refund;
use Illuminate\Http\Request;

class AdminRefundController extends Controller
{
    public function index(Request $request)
    {
        $venueIds = $this->accessibleVenueIds();
        $search = trim((string) $request->query('search'));
        $status = (string) $request->query('status', 'all');
        $approval = (string) $request->query('approval', 'all');
        $date = (string) $request->query('date', 'all');

        $query = Refund::query()
            ->with(['booking.user', 'booking.venue', 'paymentTransaction'])
            ->whereHas('booking', fn ($booking) => $booking->whereIn('venue_id', $venueIds))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('booking', function ($booking) use ($search): void {
                        $booking->where('booking_code', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($user) use ($search): void {
                                $user->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%");
                            })
                            ->orWhereHas('venue', fn ($venue) => $venue->where('name', 'like', "%{$search}%"));
                    })->orWhereHas('paymentTransaction', fn ($payment) => $payment->where('transaction_code', 'like', "%{$search}%"));
                });
            })
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($approval === 'confirmed', fn ($query) => $query->whereIn('status', ['approved', 'processed']))
            ->when($approval === 'pending', fn ($query) => $query->where('status', 'pending'))
            ->when($approval === 'rejected', fn ($query) => $query->where('status', 'rejected'))
            ->when($date === 'today', fn ($query) => $query->whereDate('created_at', today()))
            ->when($date === '7d', fn ($query) => $query->where('created_at', '>=', now()->subDays(7)))
            ->when($date === '30d', fn ($query) => $query->where('created_at', '>=', now()->subDays(30)))
            ->latest();

        $refunds = $query->paginate(15)->withQueryString();

        return view('admin.refunds.index', compact('refunds', 'search', 'status', 'approval', 'date'));
    }
}
