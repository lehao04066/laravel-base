<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use App\Models\VenueComplaint;
use App\Models\VenueComplaintHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $query = VenueComplaint::query()->with(['user', 'venue', 'respondedBy', 'history'])->latest();

        if (! $request->user()->isSuperAdmin()) {
            $query->whereIn('venue_id', $this->accessibleVenueIds())
                ->whereHas('recipients', fn ($recipients) => $recipients
                    ->where('user_id', $request->user()->id));
        }

        if ($request->filled('venue_id')) {
            $venueId = $request->integer('venue_id');
            abort_unless($request->user()->canManageVenue($venueId), 403);
            $query->where('venue_id', $venueId);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $complaints = $query->paginate(15)->withQueryString();
        $venues = Venue::accessibleTo($request->user())->orderBy('name')->get(['id', 'name']);

        return view('admin.complaints.index', compact('complaints', 'venues'));
    }

    public function respond(Request $request, VenueComplaint $venueComplaint): RedirectResponse
    {
        $this->authorizeComplaint($request, $venueComplaint);

        $validated = $request->validate([
            'status' => ['required', 'in:in_review,resolved,rejected'],
            'response' => ['required', 'string', 'min:5', 'max:4000'],
        ], [
            'status.required' => 'Vui lòng chọn trạng thái xử lý.',
            'response.required' => 'Vui lòng nhập nội dung phản hồi.',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $venueComplaint, $validated): void {
            $lockedComplaint = VenueComplaint::query()->lockForUpdate()->findOrFail($venueComplaint->id);
            $fromStatus = $lockedComplaint->status;
            $lockedComplaint->update([
                ...$validated,
                'responded_by' => $request->user()->id,
                'responded_at' => now(),
            ]);
            VenueComplaintHistory::create([
                'venue_complaint_id' => $lockedComplaint->id,
                'actor_user_id' => $request->user()->id,
                'from_status' => $fromStatus,
                'to_status' => $validated['status'],
                'response' => $validated['response'],
            ]);
            $lockedComplaint->recipients()
                ->where('user_id', $request->user()->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        });

        return back()->with('success', 'Đã cập nhật phản hồi cho khách hàng.');
    }

    private function authorizeComplaint(Request $request, VenueComplaint $complaint): void
    {
        if ($request->user()->isSuperAdmin()) {
            return;
        }

        abort_unless(
            $request->user()->canManageVenue((int) $complaint->venue_id)
                && $complaint->recipients()->where('user_id', $request->user()->id)->exists(),
            404
        );
    }
}
