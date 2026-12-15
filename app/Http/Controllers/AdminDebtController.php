<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class AdminDebtController extends Controller
{
    /**
     * Danh sách đơn còn nợ tiền (chưa thanh toán đủ, chưa hủy).
     */
    public function index(Request $request)
    {
        $bookings = Booking::with(['user', 'venue'])
            ->withSum(['paymentTransactions as paid_sum' => fn ($query) => $query->where('status', 'succeeded')], 'amount')
            ->whereIn('venue_id', $this->accessibleVenueIds())
            ->whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->when($request->filled('q'), fn ($query) => $query->where(function ($query) use ($request) {
                $query->where('booking_code', 'like', "%{$request->q}%")
                    ->orWhere('customer_phone', 'like', "%{$request->q}%")
                    ->orWhereHas('user', fn ($user) => $user->where('phone', 'like', "%{$request->q}%"));
            }))
            ->orderBy('booking_date')
            ->paginate(20)
            ->withQueryString();

        $totalDebt = $bookings->getCollection()->sum(fn ($booking) => max(0, (float) $booking->final_amount - (float) $booking->paid_sum));

        return view('admin.debts', compact('bookings', 'totalDebt'));
    }
}
