<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->query('date');
        $search = trim((string) $request->query('search'));
        $bookings = Booking::with(['user', 'venue', 'items.court'])
            ->when($date, fn ($q) => $q->whereDate('booking_date', $date))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            }))
            ->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Booking::when($date, fn ($q) => $q->whereDate('booking_date', $date))->count(),
            'confirmed' => Booking::when($date, fn ($q) => $q->whereDate('booking_date', $date))->where('status', 'confirmed')->count(),
            'checked_in' => Booking::when($date, fn ($q) => $q->whereDate('booking_date', $date))->where('status', 'checked_in')->count(),
            'paid' => Booking::when($date, fn ($q) => $q->whereDate('booking_date', $date))->where('payment_status', 'paid')->count(),
        ];

        return view('staff.desk', compact('bookings', 'stats', 'date', 'search'));
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate(['ticket_code' => ['required', 'string', 'max:100']]);
        $booking = Booking::with('items')
            ->where('booking_code', $data['ticket_code'])
            ->orWhere('check_in_token', $data['ticket_code'])
            ->first();

        if (! $booking) return back()->with('error', 'Không tìm thấy đơn hoặc mã QR hợp lệ.');
        if ($booking->payment_status !== 'paid') return back()->with('error', 'Đơn cần được thanh toán đủ trước khi check-in.');
        if ($booking->status !== 'confirmed') return back()->with('error', 'Đơn phải ở trạng thái Đã xác nhận mới được check-in.');

        DB::transaction(function () use ($booking, $request) {
            foreach ($booking->items as $item) {
                DB::table('check_ins')->updateOrInsert(
                    ['booking_id' => $booking->id, 'court_id' => $item->court_id],
                    ['check_in_time' => now(), 'method' => 'staff_manual', 'verified_by_staff_id' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()]
                );
            }
            $booking->update(['status' => 'checked_in']);
            $booking->statusHistories()->create([
                'old_status' => 'confirmed', 'new_status' => 'checked_in',
                'changed_by_user_id' => $request->user()->id,
                'reason' => 'Lễ tân xác nhận check-in tại quầy',
            ]);
        });

        return back()->with('success', "Đã check-in đơn {$booking->booking_code}.");
    }
}
