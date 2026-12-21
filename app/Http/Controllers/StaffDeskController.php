<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Product;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\CheckInService;
use App\Services\CourtAvailabilityService;
use App\Support\CourtTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            ->whereHas('booking', fn ($query) => $query->whereIn('venue_id', $venueIds)->where('status', 'checked_in')
                ->whereDate('booking_date', '>=', today()->subDay())->whereDate('booking_date', '<=', today()))
            ->orderBy('court_id')->orderBy('start_time')->get()
            ->filter(fn (BookingItem $item) => $this->bookingService->canExtendToday($item->booking->load('items')))
            ->values();

        return view('staff.desk', compact('bookings', 'stats', 'date', 'search', 'courts', 'venues', 'extendableItems'));
    }

    public function availableNow(Request $request, CourtAvailabilityService $availability)
    {
        $id = $request->validate(['venue_id' => 'required|integer'])['venue_id'];
        $this->authorizeVenue((int) $id);
        $now = now()->startOfMinute();
        $start = $now->copy()->addMinutes((30 - $now->minute % 30) % 30);
        $end = $start->copy()->addMinutes(30);
        $courts = collect();
        if ($start->diffInMinutes($end) === 30.0) {
            $date = $now->toDateString();
            $dayStart = $now->copy()->startOfDay();
            $startOffset = CourtTime::format((int) $dayStart->diffInMinutes($start));
            $endOffset = CourtTime::format((int) $dayStart->diffInMinutes($end));
            $courts = Court::where('venue_id', $id)->where('is_active', true)->orderBy('court_number')->get()
                ->filter(fn ($court) => $availability->isSlotAvailable($court->id, $date, $startOffset, $endOffset, null, true))
                ->values()->map->only(['id', 'name']);
        }

        return response()->json(['date' => $now->toDateString(), 'start' => $start->format('H:i'), 'end' => $end->format('H:i'), 'courts' => $courts]);
    }

    public function contact(Request $request)
    {
        $data = $request->validate(['venue_id' => 'required|integer', 'phone' => 'required|string|max:30']);
        $venueId = (int) $data['venue_id'];
        $this->authorizeVenue($venueId);
        $phone = trim($data['phone']);
        $name = DB::table('venue_guest_contacts')
            ->where('venue_id', $venueId)->where('phone', $phone)->value('name');
        if (! $name) {
            $previous = Booking::with('user')->where('venue_id', $venueId)
                ->where(fn ($query) => $query->where('customer_phone', $phone)
                    ->orWhereHas('user', fn ($user) => $user->where('phone', $phone)))
                ->latest('id')->first();
            $name = $previous?->customer_name ?? $previous?->user?->name;
        }

        return response()->json(['name' => $name])->header('Cache-Control', 'private, no-store');
    }

    public function storeWalkInBooking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'venue_id' => ['required', 'integer', 'exists:venues,id'],
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i', 'regex:/^(?:[01]\\d|2[0-3]):(?:00|30)$/'],
            'end_time' => ['required', 'date_format:H:i', 'regex:/^(?:(?:[01]\\d|2[0-3]):(?:00|30)|00:00)$/', function ($attribute, $value, $fail) use ($request): void {
                if (! is_string($value) || ! preg_match('/^\\d{2}:\\d{2}$/', $value)) {
                    return;
                }
                if ($value === '00:00' && (string) $request->input('start_time') > '00:00') {
                    return;
                }
                if ($value === (string) $request->input('start_time')) {
                    $fail('Giờ kết thúc phải khác giờ bắt đầu và nằm trong thời lượng cho phép.');
                }
            }],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'booking_date.after_or_equal' => 'Không thể đặt sân cho ngày trong quá khứ.',
            'start_time.regex' => 'Giờ bắt đầu phải theo mốc 30 phút.',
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
            'target_court_id' => ['nullable', 'integer'],
            'expected_start' => ['required_with:target_court_id', 'date_format:H:i'],
            'additional_minutes' => ['required', 'integer', 'in:30,60,90,120'],
        ]);
        $sourceItem = BookingItem::with('booking')->findOrFail($data['booking_item_id']);
        $this->authorizeVenue((int) $sourceItem->booking->venue_id);
        if (! $sourceItem->booking || ! $this->bookingService->canExtendToday($sourceItem->booking->load('items'))) {
            return back()->withInput()->withErrors(['booking_item_id' => 'Đơn này không còn đủ điều kiện gia hạn.']);
        }

        try {
            $extension = $this->bookingService->createExtensionBooking(
                $request->user(),
                $sourceItem,
                (int) $data['additional_minutes'],
                $data['target_court_id'] ?? null,
                $data['expected_start'] ?? null,
            );
        } catch (\Exception $exception) {
            $response = back()->withInput()->with('error', $exception->getMessage());
            try {
                return $response->with('alternatives', $this->bookingService->alternativeCourts($sourceItem, $data['additional_minutes']));
            } catch (\Exception) {
                return $response;
            }
        }

        return redirect()->route('staff.dashboard', ['date' => $extension->booking_date->toDateString()])
            ->with('success', "Đã gia hạn sân bằng đơn {$extension->booking_code}. Thu tiền của khách rồi xác nhận thanh toán.");
    }

    public function bill(Booking $booking): View
    {
        $this->authorizeVenue((int) $booking->venue_id);
        abort_if($booking->parent_booking_id, 404);
        $orders = $this->billOrders($booking)->with(['items.court', 'services.operator', 'paymentTransactions.cashier', 'invoice', 'creator'])->get();
        $products = Product::where('venue_id', $booking->venue_id)->where('is_active', true)
            ->where('stock_quantity', '>', 0)->orderBy('name')->get();

        return view('staff.bill', compact('booking', 'orders', 'products'));
    }

    private function billOrders(Booking $booking)
    {
        return Booking::where('venue_id', $booking->venue_id)
            ->where(fn ($query) => $query->whereKey($booking->id)->orWhere(fn ($children) => $children
                ->where('parent_booking_id', $booking->id)->whereNotIn('status', ['cancelled', 'expired'])))
            ->orderBy('id');
    }

    public function addService(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeVenue((int) $booking->venue_id);
        $data = $request->validate(['product_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:20', 'request_id' => 'required|uuid']);
        try {
            $this->bookingService->addDeskService($booking, $request->user(), $data['product_id'], $data['quantity'], $data['request_id']);
        } catch (\Exception $error) {
            return back()->with('error', $error->getMessage());
        }

        return back()->with('success', 'Đã ghi dịch vụ và cập nhật tồn kho.');
    }

    public function checkout(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeVenue((int) $booking->venue_id);
        $data = $request->validate(['amount' => 'required|numeric|min:0', 'method' => 'required|in:cash,transfer']);
        try {
            DB::transaction(function () use ($request, $booking, $data) {
                $root = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                if ($root->parent_booking_id || ! in_array($root->status, ['checked_in', 'completed'], true)) {
                    throw new \DomainException('Đơn chưa đủ điều kiện chốt hóa đơn.');
                }
                $orders = $this->billOrders($root)->lockForUpdate()->get();
                $balance = $orders->sum(fn ($order) => $order->outstandingAmount());
                if (round($balance, 2) !== round((float) $data['amount'], 2)) {
                    throw new \DomainException('Số còn nợ đã thay đổi. Hãy kiểm tra lại trước khi thu.');
                }
                foreach ($orders as $order) {
                    $due = $order->outstandingAmount();
                    if ($due > 0) {
                        $this->bookingService->recordPayment($order, $request->user(), $due, $data['method']);
                    }
                    if ($order->status !== 'completed') {
                        $order->statusHistories()->create(['old_status' => $order->status, 'new_status' => 'completed',
                            'changed_by_user_id' => $request->user()->id, 'reason' => 'Chốt hóa đơn tại quầy']);
                        $order->update(['status' => 'completed']);
                    }
                }
            });
        } catch (\DomainException $error) {
            return back()->with('error', $error->getMessage());
        }

        return back()->with('success', 'Đã chốt hóa đơn tại quầy.');
    }

    public function complete(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeVenue((int) $booking->venue_id);

        try {
            DB::transaction(function () use ($request, $booking): void {
                $root = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                if ($root->parent_booking_id || $root->status !== 'checked_in') {
                    throw new \DomainException('Chỉ có thể hoàn tất đơn đã check-in.');
                }

                $orders = $this->billOrders($root)->lockForUpdate()->get();
                $balance = $orders->sum(fn ($order) => $order->outstandingAmount());
                if ($balance > 0) {
                    throw new \DomainException('Đơn vẫn còn khoản chưa thanh toán. Vui lòng thu đủ tiền trước.');
                }

                foreach ($orders as $order) {
                    if ($order->status !== 'completed') {
                        $order->statusHistories()->create([
                            'old_status' => $order->status,
                            'new_status' => 'completed',
                            'changed_by_user_id' => $request->user()->id,
                            'reason' => 'Nhân viên hoàn tất đơn sau khi khách đã sử dụng sân.',
                        ]);
                        $order->update(['status' => 'completed']);
                    }
                }
            });
        } catch (\DomainException $error) {
            return back()->with('error', $error->getMessage());
        }

        return back()->with('success', 'Đã hoàn tất đơn. Khách hàng có thể gửi đánh giá.');
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate(['ticket_code' => ['required', 'string', 'max:100']]);
        $result = $this->checkInService->verifyAndCheckIn($data['ticket_code'], $request->user()->id, 'staff_manual', $this->accessibleVenueIds());

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
