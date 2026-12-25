<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\CourtMaintenance;
use App\Models\Booking;
use App\Models\Venue;
use App\Services\VenueOperationService;
use App\Support\CourtTime;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminCourtController extends Controller
{
    public function store(Request $request, int $venueId)
    {
        $venue = Venue::accessibleTo($request->user())->findOrFail($venueId);

        $validated = $request->validate([
            'court_number' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'court_type_id' => ['nullable', 'exists:court_types,id'],
            'environment' => ['nullable', 'in:indoor,outdoor'],
            'surface_type' => ['nullable', 'string', 'max:100'],
        ], [
            'court_number.required' => 'Vui lòng nhập số thứ tự sân.',
            'name.required' => 'Vui lòng nhập tên sân con.',
        ]);

        // Check unique court number in venue
        if (Court::where('venue_id', $venue->id)->where('court_number', $validated['court_number'])->exists()) {
            return back()->withErrors(['court_number' => "Số thứ tự sân {$validated['court_number']} đã tồn tại trong cụm sân này."])->withInput();
        }

        Court::create([
            'venue_id' => $venue->id,
            'court_number' => $validated['court_number'],
            'name' => $validated['name'],
            'court_type_id' => $validated['court_type_id'] ?? null,
            'environment' => $validated['environment'] ?? null,
            'surface_type' => $validated['surface_type'] ?? 'Yonex BWF Standard',
            'is_active' => true,
        ]);

        return back()->with('success', "Đã thêm sân con \"{$validated['name']}\" vào cụm sân!");
    }

    public function update(Request $request, int $id)
    {
        $court = Court::findOrFail($id);
        $this->authorizeVenue((int) $court->venue_id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'court_number' => ['required', 'integer', 'min:1'],
            'court_type_id' => ['nullable', 'exists:court_types,id'],
            'environment' => ['nullable', 'in:indoor,outdoor'],
            'surface_type' => ['nullable', 'string', 'max:100'],
        ]);

        if (Court::where('venue_id', $court->venue_id)->where('court_number', $validated['court_number'])->where('id', '!=', $court->id)->exists()) {
            return back()->withErrors(['court_number' => "Số thứ tự sân {$validated['court_number']} đã bị trùng."])->withInput();
        }

        $court->update([
            'name' => $validated['name'],
            'court_number' => $validated['court_number'],
            'court_type_id' => $validated['court_type_id'] ?? null,
            'environment' => $validated['environment'] ?? null,
            'surface_type' => $validated['surface_type'] ?? $court->surface_type,
        ]);

        return back()->with('success', "Đã cập nhật sân \"{$court->name}\" thành công!");
    }

    public function toggleActive(Request $request, VenueOperationService $operationService, int $id)
    {
        $court = Court::findOrFail($id);
        $this->authorizeVenue((int) $court->venue_id);

        if (! $court->is_active) {
            $operationService->reactivateCourt($court);

            return back()->with('success', "Đã kích hoạt lại sân \"{$court->name}\" và huỷ các kế hoạch đang chờ.");
        }

        $validated = $request->validate([
            'locked_until' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'locked_until.date_format' => 'Thời điểm mở lại không đúng định dạng.',
            'reason.required' => 'Vui lòng nhập lý do ngưng hoạt động để lập kế hoạch huỷ booking.',
        ]);

        $effectiveAt = now();
        $restoreAt = filled($validated['locked_until'] ?? null)
            ? Carbon::createFromFormat('Y-m-d\\TH:i', $validated['locked_until'])
            : null;
        if ($restoreAt && $restoreAt->lte($effectiveAt)) {
            return back()->withErrors(['locked_until' => 'Thời điểm mở lại phải sau thời điểm hiện tại.'])->withInput();
        }

        $plan = $operationService->scheduleCourtAction(
            $court,
            'deactivate',
            $effectiveAt,
            $validated['reason'],
            $request->user(),
            $restoreAt
        );
        $operationService->executeDuePlans();
        $plan->refresh();

        return back()->with('success', $restoreAt
            ? "Đã ngưng sân \"{$court->name}\" đến {$restoreAt->format('d/m/Y H:i')} và xử lý booking theo kế hoạch."
            : "Đã ngưng vĩnh viễn sân \"{$court->name}\" và xử lý booking theo kế hoạch.");
    }

    public function destroy(Request $request, VenueOperationService $operationService, int $id)
    {
        $court = Court::findOrFail($id);
        $this->authorizeVenue((int) $court->venue_id);

        $hasFutureBookings = $court->bookingItems()->with('booking')
            ->whereHas('booking', fn ($booking) => $booking->reservesCourt()->whereDate('booking_date', '>=', today()->subDay()))
            ->get()->contains(function ($item): bool {
                return $item->booking && CourtTime::at($item->booking->booking_date->toDateString(), (string) $item->end_time)->gt(now());
            });
        if ($hasFutureBookings) {
            return back()->withErrors([
                'court' => 'Không thể xóa sân con đang có đơn đặt trong tương lai. Hãy ngừng hoạt động sân để giữ nguyên lịch sử đơn.',
            ]);
        }

        $validated = $request->validate([
            'effective_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'effective_at.required' => 'Vui lòng chọn thời điểm xoá sân.',
            'effective_at.date_format' => 'Thời điểm xoá sân không đúng định dạng.',
            'reason.required' => 'Vui lòng nhập lý do xoá để lập kế hoạch huỷ booking.',
        ]);

        $effectiveAt = Carbon::createFromFormat('Y-m-d\\TH:i', $validated['effective_at']);
        if ($effectiveAt->lt(now()->startOfMinute())) {
            return back()->withErrors(['effective_at' => 'Thời điểm thực hiện phải từ hiện tại trở đi.'])->withInput();
        }

        $name = $court->name;
        $plan = $operationService->scheduleCourtAction(
            $court,
            'delete',
            $effectiveAt,
            $validated['reason'],
            $request->user()
        );
        $operationService->executeDuePlans();
        $plan->refresh();

        return back()->with('success', $plan->status === 'executed'
            ? "Đã xoá sân con \"{$name}\" và xử lý booking theo kế hoạch."
            : "Đã lập kế hoạch xoá sân con \"{$name}\" vào {$effectiveAt->format('d/m/Y H:i')}.");
    }

    public function storeMaintenance(Request $request, int $id)
    {
        $court = Court::findOrFail($id);
        $this->authorizeVenue((int) $court->venue_id);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'start_datetime' => ['required', 'date_format:Y-m-d\\TH:i'],
            'end_datetime' => ['required', 'date_format:Y-m-d\\TH:i', 'after:start_datetime'],
        ], [
            'title.required' => 'Vui lòng nhập nội dung bảo trì.',
            'title.max' => 'Nội dung bảo trì không được vượt quá 255 ký tự.',
            'start_datetime.required' => 'Vui lòng chọn thời điểm bắt đầu bảo trì.',
            'start_datetime.date_format' => 'Thời điểm bắt đầu không đúng định dạng.',
            'end_datetime.required' => 'Vui lòng chọn thời điểm kết thúc bảo trì.',
            'end_datetime.date_format' => 'Thời điểm kết thúc không đúng định dạng.',
            'end_datetime.after' => 'Thời điểm kết thúc phải sau thời điểm bắt đầu.',
        ]);

        $start = Carbon::createFromFormat('Y-m-d\\TH:i', $data['start_datetime']);
        if ($start->lte(now())) {
            return back()->withErrors(['start_datetime' => 'Thời điểm bắt đầu bảo trì phải ở tương lai.'])->withInput();
        }

        $end = Carbon::createFromFormat('Y-m-d\\TH:i', $data['end_datetime']);
        $maintenance = CourtMaintenance::create([
            'court_id' => $court->id,
            'title' => $data['title'],
            'reason' => $data['reason'] ?? null,
            'start_datetime' => $start,
            'end_datetime' => $end,
            'status' => 'scheduled',
        ]);

        $affectedBookings = Booking::query()
            ->reservesCourt()
            ->whereDate('booking_date', '>=', $start->copy()->subDay()->toDateString())
            ->whereDate('booking_date', '<=', $end->toDateString())
            ->with(['items' => fn ($items) => $items->where('court_id', $court->id)])
            ->get()
            ->filter(function (Booking $booking) use ($maintenance): bool {
                return $booking->items->contains(function ($item) use ($booking, $maintenance): bool {
                    $bookingStart = CourtTime::at($booking->booking_date->toDateString(), (string) $item->start_time);
                    $bookingEnd = CourtTime::at($booking->booking_date->toDateString(), (string) $item->end_time);

                    return $bookingStart->lt($maintenance->end_datetime) && $bookingEnd->gt($maintenance->start_datetime);
                });
            })
            ->pluck('booking_code')
            ->unique()
            ->values();

        if ($affectedBookings->isNotEmpty()) {
            return back()->with('warning', 'Đã lưu lịch bảo trì. Cảnh báo: có '.count($affectedBookings).' đơn đang hoạt động bị trùng thời gian ('.implode(', ', $affectedBookings->all()).'); cần xử lý riêng với khách.');
        }

        return back()->with('success', "Đã lập lịch bảo trì cho sân \"{$court->name}\".");
    }

    public function cancelMaintenance(int $maintenanceId)
    {
        $maintenance = CourtMaintenance::with('court')->findOrFail($maintenanceId);
        $this->authorizeVenue((int) $maintenance->court->venue_id);

        if ($maintenance->status !== 'cancelled') {
            $maintenance->update(['status' => 'cancelled']);
        }

        return back()->with('success', 'Đã hủy lịch bảo trì.');
    }
}
