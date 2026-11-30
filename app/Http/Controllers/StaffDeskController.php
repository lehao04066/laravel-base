<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\CheckInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffDeskController extends Controller
{
    public function __construct(private readonly CheckInService $checkInService)
    {
    }

    public function index(Request $request): View
    {
        $date = $request->query('date');
        $search = trim((string) $request->query('search'));
        $bookings = Booking::with(['user', 'venue', 'items.court'])
            ->when($date, fn ($query) => $query->whereDate('booking_date', $date))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('booking_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"));
            }))
            ->latest('booking_date')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Booking::when($date, fn ($query) => $query->whereDate('booking_date', $date))->count(),
            'confirmed' => Booking::when($date, fn ($query) => $query->whereDate('booking_date', $date))->where('status', 'confirmed')->count(),
            'checked_in' => Booking::when($date, fn ($query) => $query->whereDate('booking_date', $date))->where('status', 'checked_in')->count(),
            'paid' => Booking::when($date, fn ($query) => $query->whereDate('booking_date', $date))->where('payment_status', 'paid')->count(),
        ];

        return view('staff.desk', compact('bookings', 'stats', 'date', 'search'));
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate(['ticket_code' => ['required', 'string', 'max:100']]);
        $result = $this->checkInService->verifyAndCheckIn($data['ticket_code'], $request->user()->id);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
