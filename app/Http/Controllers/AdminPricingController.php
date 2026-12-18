<?php

namespace App\Http\Controllers;

use App\Models\CourtPricingRule;
use App\Models\ActivityLog;
use App\Models\CourtType;
use App\Models\OperatingHour;
use App\Models\Venue;
use App\Models\VenueHoliday;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPricingController extends Controller
{
    public function index(Request $request)
    {
        $venues = $this->accessibleVenues()->get();
        $venueId = $request->query('venue_id', $venues->first()?->id);
        $venue = $this->accessibleVenues()->with(['pricingRules', 'operatingHours', 'holidays'])->find($venueId) ?? $venues->first();
        $rules = $venue ? $venue->pricingRules : collect();
        $operatingHours = $venue ? $venue->operatingHours->sortBy('day_of_week') : collect();
        $holidays = $venue ? $venue->holidays->sortBy('holiday_date') : collect();
        $courtTypes = CourtType::all();

        return view('admin.pricing', compact('venues', 'venue', 'rules', 'operatingHours', 'holidays', 'courtTypes'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'rules' => ['required', 'array'],
            'rules.*.id' => ['required', 'exists:court_pricing_rules,id'],
            'rules.*.price_per_hour' => ['required', 'numeric', 'min:0'],
        ]);

        foreach ($request->rules as $ruleData) {
            $rule = CourtPricingRule::whereIn('venue_id', $this->accessibleVenueIds())->findOrFail($ruleData['id']);
            $before = ['price_per_hour' => (float) $rule->price_per_hour];
            $rule->update(['price_per_hour' => $ruleData['price_per_hour']]);
            if ($before['price_per_hour'] !== (float) $rule->fresh()->price_per_hour) {
                ActivityLog::record($request->user(), (int) $rule->venue_id, 'pricing.updated', $rule,
                    "Đổi giá khung {$rule->name} ({$rule->start_time}–{$rule->end_time}).",
                    $before, ['price_per_hour' => (float) $rule->fresh()->price_per_hour]);
            }
        }

        return back()->with('success', 'Cập nhật bảng giá theo giờ thành công!');
    }

    public function storeRule(Request $request)
    {
        $validated = $request->validate([
            'venue_id' => ['required', 'exists:venues,id'],
            'name' => ['required', 'string', 'max:255'],
            'day_type' => ['required', 'in:all,weekday,weekend,holiday'],
            'start_time' => ['required', 'date_format:H:i,H:i:s'],
            'end_time' => ['required', 'date_format:H:i,H:i:s', 'after:start_time'],
            'price_per_hour' => ['required', 'numeric', 'min:0'],
            'is_peak' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Vui lòng nhập tên khung giá.',
            'start_time.required' => 'Vui lòng chọn giờ bắt đầu.',
            'end_time.required' => 'Vui lòng chọn giờ kết thúc.',
            'end_time.after' => 'Giờ kết thúc phải sau giờ bắt đầu.',
            'price_per_hour.required' => 'Vui lòng nhập giá theo giờ.',
        ]);

        $this->authorizeVenue((int) $validated['venue_id']);

        $rule = DB::transaction(function () use ($validated, $request) {
            Venue::whereKey($validated['venue_id'])->lockForUpdate()->firstOrFail();
            $start = strlen($validated['start_time']) === 5 ? $validated['start_time'].':00' : $validated['start_time'];
            $end = strlen($validated['end_time']) === 5 ? $validated['end_time'].':00' : $validated['end_time'];
            $overlap = CourtPricingRule::where('venue_id', $validated['venue_id'])
                ->when($validated['day_type'] !== 'all', fn ($query) => $query->whereIn('day_type', ['all', $validated['day_type']]))
                ->where('start_time', '<', $end)->where('end_time', '>', $start)->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['start_time' => 'Khung giờ này chồng lên một mức giá hiện có.']);
            }
            return CourtPricingRule::create([
                'venue_id' => $validated['venue_id'],
                'name' => $validated['name'],
                'day_type' => $validated['day_type'],
                'start_time' => $start,
                'end_time' => $end,
                'price_per_hour' => $validated['price_per_hour'],
                'is_peak' => $request->boolean('is_peak'),
            ]);
        });
        ActivityLog::record($request->user(), (int) $rule->venue_id, 'pricing.created', $rule, "Tạo khung giá {$rule->name}.", null, $rule->only(['name', 'day_type', 'start_time', 'end_time', 'price_per_hour']));

        return back()->with('success', 'Đã thêm khung giá mới thành công!');
    }

    public function destroyRule(int $id)
    {
        $rule = CourtPricingRule::whereIn('venue_id', $this->accessibleVenueIds())->findOrFail($id);
        $before = $rule->only(['name', 'day_type', 'start_time', 'end_time', 'price_per_hour']);
        $rule->delete();
        ActivityLog::record(request()->user(), (int) $rule->venue_id, 'pricing.deleted', $rule, "Xóa khung giá {$rule->name}.", $before, null);

        return back()->with('success', 'Đã xóa khung giá!');
    }

    public function updateOperatingHours(Request $request)
    {
        $request->validate([
            'venue_id' => ['required', 'exists:venues,id'],
            'hours' => ['required', 'array'],
            'hours.*.id' => ['required', 'exists:operating_hours,id'],
            'hours.*.open_time' => ['required'],
            'hours.*.close_time' => ['required'],
            'slot_duration_minutes' => ['required', 'integer', Rule::in([30, 60])],
        ]);

        $venue = $this->accessibleVenues()->findOrFail($request->venue_id);
        $venue->update(['slot_duration_minutes' => (int) $request->slot_duration_minutes]);

        foreach ($request->hours as $item) {
            $isClosed = isset($item['is_closed']) && $item['is_closed'] == '1';
            OperatingHour::where('id', $item['id'])
                ->where('venue_id', $venue->id)
                ->update([
                    'open_time' => strlen($item['open_time']) === 5 ? $item['open_time'].':00' : $item['open_time'],
                    'close_time' => strlen($item['close_time']) === 5 ? $item['close_time'].':00' : $item['close_time'],
                    'is_closed' => $isClosed,
                ]);
        }

        // Also update venue default opening & closing time if day 1 (Monday) is updated
        $mondayHour = OperatingHour::where('venue_id', $venue->id)->where('day_of_week', 1)->first();
        if ($mondayHour) {
            $venue->update([
                'opening_time' => $mondayHour->open_time,
                'closing_time' => $mondayHour->close_time,
            ]);
        }

        return back()->with('success', 'Đã cập nhật giờ mở/đóng cửa cho cụm sân!');
    }

    public function storeHoliday(Request $request)
    {
        $validated = $request->validate([
            'venue_id' => ['required', 'exists:venues,id'],
            'holiday_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:120'],
        ], [
            'holiday_date.required' => 'Vui lòng chọn ngày lễ.',
            'name.required' => 'Vui lòng nhập tên ngày lễ.',
        ]);

        $this->authorizeVenue((int) $validated['venue_id']);

        if (VenueHoliday::where('venue_id', $validated['venue_id'])
            ->whereDate('holiday_date', $validated['holiday_date'])
            ->exists()) {
            return back()->withErrors(['holiday_date' => 'Ngày lễ này đã được khai báo cho cụm sân.'])->withInput();
        }

        VenueHoliday::create($validated);

        return back()->with('success', 'Đã thêm ngày lễ. Bảng giá ngày lễ sẽ được áp dụng khi khách đặt sân.');
    }

    public function destroyHoliday(int $id)
    {
        $holiday = VenueHoliday::whereIn('venue_id', $this->accessibleVenueIds())->findOrFail($id);
        $holiday->delete();

        return back()->with('success', 'Đã xóa ngày lễ.');
    }
}
