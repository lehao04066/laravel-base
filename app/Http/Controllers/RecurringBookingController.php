<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Booking;
use App\Models\RecurringContract;
use App\Models\Venue;
use App\Services\RecurringBookingService;
use App\Services\VnpayService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class RecurringBookingController extends Controller
{
    public function create(Request $request)
    {
        $venues = Venue::query()
            ->visibleToCustomers()
            ->with(['courts' => fn ($query) => $query->where('is_active', true)->orderBy('court_number')])
            ->orderBy('name')
            ->get();

        $selectedVenueId = $request->query('venue_id');

        return view('customer.recurring_booking', compact('venues', 'selectedVenueId'));
    }

    public function preview(Request $request, RecurringBookingService $recurringService)
    {
        $data = $this->validated($request);
        [$venue, $court] = $this->venueAndCourt($data);
        $preview = $recurringService->preview($venue, $court, $data);

        return view('customer.recurring_preview', compact('data', 'venue', 'court') + $preview);
    }

    public function store(Request $request, RecurringBookingService $recurringService)
    {
        $data = $this->validated($request);
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Vui lòng xác nhận lịch sau khi kiểm tra các buổi bị trùng.']);
        [$venue, $court] = $this->venueAndCourt($data);
        $preview = $recurringService->preview($venue, $court, $data);

        if ($preview['occurrences'] === [] || count($preview['conflicts']) === count($preview['occurrences'])) {
            return back()->with('error', 'Không có buổi nào còn trống trong khoảng thời gian đã chọn.')->withInput();
        }

        $contract = RecurringContract::create([
            'user_id' => Auth::id(),
            'venue_id' => $venue->id,
            'court_id' => $court->id,
            'frequency' => $data['frequency'],
            'day_of_week' => (int) ($data['day_of_week'] ?? 1),
            'day_of_month' => $data['frequency'] === 'monthly' ? (int) $data['day_of_month'] : null,
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            // Kept as zero for compatibility with the legacy database column.
            'weekly_amount' => 0,
            'status' => 'active',
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('my-recurring-bookings')
            ->with('success', 'Đã lưu lịch định kỳ. Sân chỉ được giữ khi bạn bắt đầu thanh toán cho từng buổi.');
    }

    public function mine(Request $request, RecurringBookingService $recurringService)
    {
        $contracts = RecurringContract::query()
            ->where('user_id', $request->user()->id)
            ->with(['venue', 'court'])
            ->latest()
            ->get();

        $schedules = $contracts->map(function (RecurringContract $contract) use ($recurringService) {
            $dates = $recurringService->upcomingOccurrences($contract);
            $bookings = Booking::query()
                ->where('recurring_contract_id', $contract->id)
                ->whereIn('booking_date', array_map(fn ($date) => $date->toDateString(), $dates))
                ->latest('id')->get()->keyBy(fn (Booking $booking) => $booking->booking_date->toDateString());

            return [
                'contract' => $contract,
                'sessions' => collect($dates)->map(function ($date) use ($bookings) {
                    $booking = $bookings->get($date->toDateString());
                    if ($booking?->status === 'pending_payment'
                        && $booking->created_at->lte(now()->subMinutes((int) config('booking.payment_hold_minutes', 3)))) {
                        $booking = null;
                    }

                    return ['date' => $date, 'booking' => $booking];
                }),
            ];
        });

        $paymentGateways = [
            'vnpay' => \App\Services\PlatformPaymentSettings::gatewayEnabled('vnpay'),
        ];

        return view('customer.my_recurring_bookings', compact('schedules', 'paymentGateways'));
    }

    public function bookSession(Request $request, RecurringContract $contract, RecurringBookingService $recurringService, VnpayService $vnpayService)
    {
        abort_unless((int) $contract->user_id === (int) $request->user()->id, 404);
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'payment_method' => ['required', 'in:wallet,vnpay'],
            'payment_mode' => ['required', 'in:deposit,full'],
        ], [
            'date.required' => 'Vui lòng chọn ngày của buổi định kỳ.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Chỉ hỗ trợ Ví GoSport hoặc VNPay.',
            'payment_mode.required' => 'Vui lòng chọn hình thức thanh toán.',
        ]);

        try {
            $booking = $recurringService->bookSession(
                $contract,
                $request->user(),
                $data['date'],
                $data['payment_method'],
                $data['payment_mode']
            );
        } catch (Exception $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($data['payment_method'] === 'vnpay') {
            try {
                return redirect()->away($vnpayService->createPaymentUrl($booking, (string) $request->ip()));
            } catch (Throwable $exception) {
                return redirect()->route('my-bookings.show', $booking->booking_code)
                    ->with('error', $exception->getMessage());
            }
        }

        return redirect()->route('my-bookings.show', $booking->booking_code)
            ->with('success', $data['payment_mode'] === 'deposit'
                ? 'Đã thanh toán tiền cọc qua Ví GoSport. Phần còn lại được ghi nhận trong đơn.'
                : 'Đã thanh toán toàn bộ buổi định kỳ qua Ví GoSport.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'venue_id' => ['required', 'exists:venues,id'],
            'court_id' => ['required', 'exists:courts,id'],
            'frequency' => ['required', 'in:weekly,monthly'],
            'day_of_week' => ['nullable', 'integer', 'between:0,6', 'required_if:frequency,weekly'],
            'day_of_month' => ['nullable', 'integer', 'between:1,31', 'required_if:frequency,monthly'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request): void {
                if (! is_string($value) || ! preg_match('/^\d{2}:\d{2}$/', $value)) {
                    return;
                }
                if ($value === (string) $request->input('start_time')) {
                    $fail('Giờ kết thúc phải khác giờ bắt đầu.');
                }
            }],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'venue_id.required' => 'Vui lòng chọn cụm sân.',
            'venue_id.exists' => 'Cụm sân được chọn không tồn tại.',
            'court_id.required' => 'Vui lòng chọn sân con.',
            'court_id.exists' => 'Sân con được chọn không tồn tại.',
            'frequency.required' => 'Vui lòng chọn tần suất đặt lịch.',
            'frequency.in' => 'Tần suất chỉ có thể là hàng tuần hoặc hàng tháng.',
            'day_of_week.required_if' => 'Vui lòng chọn thứ cố định hàng tuần.',
            'day_of_week.integer' => 'Thứ trong tuần không hợp lệ.',
            'day_of_week.between' => 'Thứ trong tuần không hợp lệ.',
            'day_of_month.required_if' => 'Vui lòng chọn ngày trong tháng.',
            'day_of_month.integer' => 'Ngày trong tháng phải là số nguyên.',
            'day_of_month.between' => 'Ngày trong tháng phải từ 1 đến 31.',
            'start_time.required' => 'Vui lòng chọn giờ bắt đầu.',
            'start_time.date_format' => 'Giờ bắt đầu không đúng định dạng.',
            'end_time.required' => 'Vui lòng chọn giờ kết thúc.',
            'end_time.date_format' => 'Giờ kết thúc không đúng định dạng.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu.',
            'start_date.date' => 'Ngày bắt đầu không hợp lệ.',
            'start_date.after_or_equal' => 'Ngày bắt đầu không được ở quá khứ.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc lịch định kỳ.',
            'end_date.date' => 'Ngày kết thúc không hợp lệ.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
            'notes.max' => 'Ghi chú không được vượt quá 1.000 ký tự.',
        ]);

        return $data;
    }

    /** @return array{0: Venue, 1: Court} */
    private function venueAndCourt(array $data): array
    {
        $venue = Venue::query()->visibleToCustomers()->findOrFail($data['venue_id']);
        $court = Court::query()
            ->whereKey($data['court_id'])
            ->where('venue_id', $venue->id)
            ->where('is_active', true)
            ->firstOrFail();

        return [$venue, $court];
    }
}
