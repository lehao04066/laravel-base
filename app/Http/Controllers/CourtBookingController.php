<?php

namespace App\Http\Controllers;

use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Product;
use App\Models\PlatformSetting;
use App\Models\Venue;
use App\Services\BookingNotifier;
use App\Services\BookingService;
use App\Services\CourtAvailabilityService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourtBookingController extends Controller
{
    protected CourtAvailabilityService $availabilityService;

    protected BookingService $bookingService;

    public function __construct(
        CourtAvailabilityService $availabilityService,
        BookingService $bookingService
    ) {
        $this->availabilityService = $availabilityService;
        $this->bookingService = $bookingService;
    }

    public function showVenue(string $slug, Request $request)
    {
        $venue = Venue::with(['amenities', 'courts.courtType', 'courts.maintenanceWindows', 'pricingRules', 'operatingHours', 'holidays'])
            ->where('slug', $slug)
            ->visibleToCustomers()
            ->firstOrFail();

        $reviewStats = $venue->approvedReviews()
            ->selectRaw('COALESCE(AVG(rating), 0) as average_rating, COUNT(*) as reviews_count')
            ->first();
        $venueRatingAverage = (int) ($reviewStats?->reviews_count ?? 0) > 0
            ? round((float) $reviewStats->average_rating, 1)
            : null;
        $venueReviewsCount = (int) ($reviewStats?->reviews_count ?? 0);
        $approvedReviews = $venue->approvedReviews()
            ->with(['user', 'reply.user'])
            ->latest()
            ->limit(10)
            ->get();

        $request->validate(['date' => 'sometimes|date_format:Y-m-d']);
        $selectedDate = $request->query('date', Carbon::today()->toDateString());
        if (Carbon::parse($selectedDate)->lt(Carbon::today())) {
            $selectedDate = Carbon::today()->toDateString();
        }

        $selectedOperatingHour = $venue->operatingHours->firstWhere(
            'day_of_week',
            Carbon::parse($selectedDate)->dayOfWeek
        );
        $selectedOpeningTime = $selectedOperatingHour?->open_time ?? $venue->opening_time;
        $selectedClosingTime = $selectedOperatingHour?->close_time ?? $venue->closing_time;
        $isClosedOnSelectedDate = (bool) ($selectedOperatingHour?->is_closed ?? false);

        $courts = $venue->courts->where('is_active', true)->values();

        // Load booking items for every court in one query. Slot generation then
        // works from these in-memory relations instead of issuing a query per slot.
        $courtIds = $courts->pluck('id');
        $bookedItemsByCourt = BookingItem::query()
            ->with('booking')
            ->whereIn('court_id', $courtIds)
            ->whereHas('booking', function ($query) use ($selectedDate) {
                $date = Carbon::parse($selectedDate);
                $query->where('booking_date', '>=', $date->copy()->subDay()->startOfDay()->toDateTimeString())
                    ->where('booking_date', '<', $date->copy()->addDay()->startOfDay()->toDateTimeString())
                    ->reservesCourt();
            })
            ->get()
            ->groupBy('court_id');

        // Generate slots for each court
        $courtSlotsData = [];
        foreach ($courts as $court) {
            $court->setRelation('venue', $venue);
            $court->setRelation('bookingItems', $bookedItemsByCourt->get($court->id, collect()));
            $slots = $this->availabilityService->getCourtSlots($court, $selectedDate);
            $courtSlotsData[$court->id] = $slots;
        }

        $timeFilters = collect($courtSlotsData)
            ->flatMap(fn ($slots) => $slots)
            ->unique('start_time')
            ->sortBy('start_time')
            ->values();
        $selectedTimeSlot = 'all';
        $slotAvailabilityByCourt = collect($courtSlotsData)
            ->map(fn ($slots) => $slots->map(fn ($slot) => [
                'start_time' => $slot['start_time'],
                'status' => $slot['status'],
                'is_available' => $slot['is_available'],
            ])->values())
            ->all();

        $savedVouchers = Auth::check()
            ? Auth::user()->savedVouchers()
                ->where('vouchers.is_active', true)
                ->whereDate('vouchers.start_date', '<=', now())
                ->whereDate('vouchers.end_date', '>=', now())
                ->whereColumn('vouchers.used_count', '<', 'vouchers.usage_limit')
                ->whereDoesntHave('redemptions', fn ($query) => $query->where('user_id', Auth::id()))
                ->orderBy('vouchers.end_date')
                ->get()
            : collect();
        $isFavorite = Auth::check()
            && Auth::user()->favoriteVenues()->whereKey($venue->id)->exists();
        $products = Product::query()
            ->where('venue_id', $venue->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $defaultCancellationCutoffHours = PlatformSetting::read('booking_cancel_cutoff_hours', (int) config('booking.cancellation.cutoff_hours', 24));
        $defaultCancellationRefundPercentage = PlatformSetting::read('booking_refund_percentage', (float) config('booking.cancellation.refund_percentage', 100));

        return view('customer.venue_detail', compact(
            'venue', 'courts', 'selectedDate', 'courtSlotsData', 'timeFilters',
            'selectedTimeSlot', 'slotAvailabilityByCourt', 'savedVouchers',
            'selectedOpeningTime', 'selectedClosingTime', 'isClosedOnSelectedDate',
            'venueRatingAverage', 'venueReviewsCount', 'approvedReviews', 'isFavorite', 'products',
            'defaultCancellationCutoffHours', 'defaultCancellationRefundPercentage'
        ));
    }

    public function getSlotsApi(int $courtId, Request $request)
    {
        $request->validate(['date' => 'sometimes|date_format:Y-m-d']);
        $court = Court::with('venue')->where('is_active', true)
            ->whereHas('venue', fn ($query) => $query->visibleToCustomers())->findOrFail($courtId);
        $date = $request->query('date', Carbon::today()->toDateString());

        $slots = $this->availabilityService->getCourtSlots($court, $date);

        return response()->json([
            'success' => true,
            'court' => $court,
            'date' => $date,
            'slots' => $slots,
        ]);
    }

    public function submitBooking(Request $request, BookingNotifier $notifier)
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để tiến hành đặt sân.');
        }

        $request->validate([
            'venue_id' => ['required', 'exists:venues,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.court_id' => ['required', 'exists:courts,id'],
            'slots.*.start_time' => ['required', 'string'],
            'slots.*.end_time' => ['required', 'string'],
            'services' => ['nullable', 'array'],
            'services.*' => ['nullable', 'integer', 'min:0', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'payment_method' => ['required_with:payment_mode', 'in:wallet,vnpay,momo,zalopay,cash'],
            'payment_mode' => ['required_with:payment_method', 'in:deposit,full'],
        ], [
            'slots.required' => 'Vui lòng chọn ít nhất một khung giờ sân để đặt.',
            'booking_date.after_or_equal' => 'Không thể đặt sân cho ngày trong quá khứ.',
        ]);

        $venue = Venue::visibleToCustomers()->findOrFail($request->venue_id);
        $user = Auth::user();
        $date = $request->booking_date;
        $slots = $request->slots;

        try {
            $booking = $this->bookingService->createBooking(
                $user,
                $venue,
                $date,
                $slots,
                $request->notes,
                $request->voucher_code,
                $request->input('payment_method', 'pay_at_venue'),
                $request->input('payment_mode', 'full'),
                null,
                null,
                false,
                $request->input('services', [])
            );

            $notifier->toVenueAdmins($booking, 'booking_created', "Đơn mới {$booking->booking_code} tại {$venue->name} ngày {$booking->booking_date->format('d/m/Y')}.");

            return redirect()->route('my-bookings.show', $booking->booking_code)
                ->with('success', "Đặt sân thành công! Mã đặt sân của bạn là: {$booking->booking_code}. Giảm giá: ".number_format((float) $booking->discount_amount, 0, ',', '.').'đ.');
        } catch (\App\Exceptions\SlotUnavailable $e) {
            return redirect()->route('venues.show', [
                'slug' => $venue->slug, 'date' => $date, 'slot_conflict' => 1,
            ])->withInput();
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
