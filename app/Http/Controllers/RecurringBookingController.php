<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\RecurringContract;
use App\Models\Venue;
use App\Services\RecurringBookingService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            'weekly_amount' => (float) ($data['weekly_amount'] ?? 0),
            'status' => 'active',
            'notes' => $data['notes'] ?? null,
        ]);

        try {
            $result = $recurringService->generate($contract);
        } catch (Exception $exception) {
            $contract->delete();
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $message = "Đã tạo lịch định kỳ và {$result['created']} buổi đặt sân.";
        if ($result['skipped'] !== []) {
            $message .= ' Các buổi bị trùng đã được bỏ qua: '.implode(', ', $result['skipped']).'.';
        }

        return redirect()->route('my-bookings')->with('success', $message);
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
            'weekly_amount' => ['nullable', 'numeric', 'min:0'],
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
            'weekly_amount.numeric' => 'Giá tham khảo phải là số.',
            'weekly_amount.min' => 'Giá tham khảo không được nhỏ hơn 0.',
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
