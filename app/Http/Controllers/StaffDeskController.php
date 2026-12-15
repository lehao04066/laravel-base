<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\CheckInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class StaffDeskController extends Controller
{
    public function __construct(
        private readonly CheckInService $checkInService,
        private readonly BookingService $bookingService
    ) {}

    public function index(Request $request): View
    {
        $date = $request->query('date');
        $search = trim((string) $request->query('search'));
        $venueIds = $this->accessibleVenueIds();
        $bookings = Booking::with(['user', 'venue', 'items.court', 'parentBooking'])
            ->whereIn('venue_id', $venueIds)
            ->when($date, fn ($query) => $query->whereDate('booking_date', $date))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"));
            }))
            ->latest('booking_date')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Booking::whereIn('venue_id', $venueIds)->when($date, fn ($query) => $query->whereDate('booking_date', $date))->count(),
            'confirmed' => Booking::whereIn('venue_id', $venueIds)->when($date, fn ($query) => $query->whereDate('booking_date', $date))->where('status', 'confirmed')->count(),
            'checked_in' => Booking::whereIn('venue_id', $venueIds)->when($date, fn ($query) => $query->whereDate('booking_date', $date))->where('status', 'checked_in')->count(),
            'paid' => Booking::whereIn('venue_id', $venueIds)->when($date, fn ($query) => $query->whereDate('booking_date', $date))->where('payment_status', 'paid')->count(),
        ];

        $courts = Court::with('venue')
            ->whereIn('venue_id', $venueIds)
            ->where('is_active', true)
            ->whereHas('venue', fn ($query) => $query->where('is_active', true))
            ->orderBy('venue_id')->orderBy('court_number')->get();
        $venues = Venue::whereIn('id', $venueIds)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $extendableItems = BookingItem::with(['booking.user', 'booking.venue', 'court'])
            ->whereHas('booking', fn ($query) => $query->whereIn('venue_id', $venueIds)->where('status', 'checked_in')->whereDate('booking_date', today()))
            ->orderBy('court_id')->orderBy('start_time')->get();

        return view('staff.desk', compact('bookings', 'stats', 'date', 'search', 'courts', 'venues', 'extendableItems'));
    }

    public function storeWalkInBooking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'venue_id' => ['required', 'integer', 'exists:venues,id'],
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i', 'regex:/^(?:[01]\\d|2[0-3]):(?:00|30)$/'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time', 'regex:/^(?:[01]\\d|2[0-3]):(?:00|30)$/'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'booking_date.after_or_equal' => 'Không thể đặt sân cho ngày trong quá khứ.',
            'start_time.regex' => 'Giờ bắt đầu phải theo mốc 30 phút.',
            'end_time.after' => 'Giờ kết thúc phải sau giờ bắt đầu.',
            'end_time.regex' => 'Giờ kết thúc phải theo mốc 30 phút.',
        ]);
        $this->authorizeVenue((int) $data['venue_id']);

        $court = Court::with('venue')->whereKey($data['court_id'])
            ->where('venue_id', $data['venue_id'])->first();
        if (! $court) {
            return back()->withInput()->withErrors(['court_id' => 'Sân không thuộc khu vực đã chọn.']);
        }
        if (! $court->is_active || ! $court->venue || ! $court->venue->is_active) {
            return back()->withInput()->with('error', 'Sân hoặc cụm sân hiện không hoạt động.');
        }

        try {
            $booking = $this->bookingService->createWalkInBooking(
                $request->user(),
                $court->venue,
                $court,
                $data['booking_date'],
                $data['start_time'],
                $data['end_time'],
                $data['customer_name'],
                $data['customer_phone'],
                $data['notes'] ?? null
            );
        } catch (Throwable $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('staff.dashboard', ['date' => $booking->booking_date->toDateString()])
            ->with('success', "Đã tạo đơn tại quầy {$booking->booking_code}; khung giờ đã được giữ. Xác nhận tiền sau khi thu của khách.");
    }

    public function extendBooking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'booking_item_id' => ['required', 'integer', 'exists:booking_items,id'],
            'additional_minutes' => ['required', 'integer', 'in:30,60,90,120'],
        ]);
        $sourceItem = BookingItem::with('booking')->findOrFail($data['booking_item_id']);
        $this->authorizeVenue((int) $sourceItem->booking->venue_id);
        if (! $sourceItem->booking || $sourceItem->booking->status !== 'checked_in' || ! $sourceItem->booking->booking_date->isToday()) {
            return back()->withInput()->withErrors(['booking_item_id' => 'Đơn này không còn đủ điều kiện gia hạn.']);
        }

        try {
            $extension = $this->bookingService->createExtensionBooking(
                $request->user(),
                $sourceItem,
                (int) $data['additional_minutes']
            );
        } catch (Throwable $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('staff.dashboard', ['date' => $extension->booking_date->toDateString()])
            ->with('success', "Đã gia hạn sân bằng đơn {$extension->booking_code}. Thu tiền của khách rồi xác nhận thanh toán.");
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate(['ticket_code' => ['required', 'string', 'max:100']]);
        $result = $this->checkInService->verifyAndCheckIn($data['ticket_code'], $request->user()->id, 'staff_manual', $this->accessibleVenueIds());

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
