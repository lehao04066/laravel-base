<?php

namespace App\Http\Controllers;

use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Product;
use App\Models\PlatformSetting;
use App\Services\PlatformPaymentSettings;
use App\Models\Venue;
use App\Services\BookingNotifier;
use App\Services\BookingService;
use App\Services\CourtAvailabilityService;
use App\Services\CourtSuggestionService;
use App\Support\CourtTime;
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
        $venue = Venue::with(['amenities', 'courts.courtType', 'courts.maintenanceWindows', 'pricingRules', 'operatingHours', 'holidays', 'cancellationPolicies'])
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
        $maximumBookingDate = $venue->maximum_advance_days !== null
            ? Carbon::today()->addDays((int) $venue->maximum_advance_days)->toDateString()
            : null;
        $dateLimitReached = $maximumBookingDate !== null && $selectedDate > $maximumBookingDate;
        if ($dateLimitReached) {
            $selectedDate = $maximumBookingDate;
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

        // Chỉ chọn trước phương án gợi ý nếu các khung giờ vẫn còn trống.
        $initialSelection = [];
        $suggestCourt = $request->query('suggest_court');
        $suggestStart = $request->query('suggest_start');
        $suggestEnd = $request->query('suggest_end');
        if (is_scalar($suggestCourt) && is_scalar($suggestStart) && isset($courtSlotsData[(int) $suggestCourt])) {
            $court = $courts->firstWhere('id', (int) $suggestCourt);
            $slots = $courtSlotsData[(int) $suggestCourt]->values();
            $index = $slots->search(fn ($slot) => $slot['start_time'] === $suggestStart);
            $duration = in_array((int) $venue->slot_duration_minutes, [30, 60], true) ? (int) $venue->slot_duration_minutes : 60;
            $count = (int) ceil(max($duration, (int) ($venue->minimum_booking_minutes ?? $duration)) / $duration);
            if (is_string($suggestEnd) && preg_match('/^(?:(?:[01]\d|2[0-3]):[0-5]\d:00|24:00:00)$/', $suggestEnd)) {
                $suggestedMinutes = CourtTime::minutes($suggestEnd) - CourtTime::minutes((string) $suggestStart);
                if ($suggestedMinutes <= 0) {
                    $suggestedMinutes += 24 * 60;
                }
                $count = $suggestedMinutes >= $duration && $suggestedMinutes % $duration === 0
                    ? intdiv($suggestedMinutes, $duration)
                    : 0;
            }
            $selection = [];
            if ($index !== false && $count <= (float) config('booking.max_duration_hours', 4) * 60 / $duration) {
                $end = (string) $suggestStart;
                for ($i = 0; $i < $count; $i++) {
                    $slot = $slots->get($index + $i);
                    if (! $slot || ! $slot['is_available'] || $slot['start_time'] !== $end) {
                        $selection = [];
                        break;
                    }
                    $selection[] = [
                        'court_id' => $court->id, 'court_name' => $court->name,
                        'start_time' => $slot['start_time'], 'end_time' => $slot['end_time'],
                        'display_time' => $slot['display_time'], 'price' => $slot['price'],
                    ];
                    $end = $slot['end_time'];
                }
                if (is_string($suggestEnd) && $end !== $suggestEnd) {
                    $selection = [];
                }
            }
            $initialSelection = $selection;
        }

        $timeFilters = collect($courtSlotsData)
            ->flatMap(fn ($slots) => $slots)
            ->reject(fn ($slot) => $slot['status'] === 'past')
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
                ->whereDoesntHave('redemptions', fn ($query) => $query
                    ->where('user_id', Auth::id())
                    ->whereNull('released_at'))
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
        $paymentGateways = collect(PlatformPaymentSettings::ONLINE_GATEWAYS)
            ->mapWithKeys(fn (string $gateway) => [$gateway => PlatformPaymentSettings::gatewayEnabled($gateway)])->all();

        return view('customer.venue_detail', compact(
            'venue', 'courts', 'selectedDate', 'courtSlotsData', 'timeFilters',
            'selectedTimeSlot', 'slotAvailabilityByCourt', 'savedVouchers', 'initialSelection',
            'selectedOpeningTime', 'selectedClosingTime', 'isClosedOnSelectedDate',
            'venueRatingAverage', 'venueReviewsCount', 'approvedReviews', 'isFavorite', 'products',
            'defaultCancellationCutoffHours', 'defaultCancellationRefundPercentage', 'paymentGateways',
            'maximumBookingDate', 'dateLimitReached'
        ));
    }

    public function suggestions(int $courtId, Request $request, CourtSuggestionService $suggestions)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start' => ['required', 'string', 'regex:/^(?:[0-3][0-9]|4[0-7]):[0-5][0-9]:00$/'],
        ]);

        return response()->json(['suggestions' => $suggestions->find($courtId, $data['date'], $data['start'])]);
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
            'payment_method' => ['required_with:payment_mode', 'in:wallet,vnpay,cash'],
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
            $conflict = collect($slots)->first(fn ($slot) => ! $this->availabilityService->isSlotAvailable(
                (int) $slot['court_id'], $date, $slot['start_time'], $slot['end_time']
            )) ?? $slots[0];
            return redirect()->route('venues.show', [
                'slug' => $venue->slug, 'date' => $date, 'slot_conflict' => 1,
                'conflict_court' => $conflict['court_id'], 'conflict_start' => $conflict['start_time'],
            ])->withInput();
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
