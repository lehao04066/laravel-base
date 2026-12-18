<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Venue;
use App\Models\VenueComplaint;
use App\Models\VenueComplaintHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerSupportController extends Controller
{
    public function index(Request $request): View
    {
        $venues = Venue::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $complaints = VenueComplaint::query()
            ->with(['venue', 'respondedBy', 'history'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('customer.support', compact('venues', 'complaints'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'venue_id' => ['required', 'integer', 'exists:venues,id'],
            'category' => ['required', 'in:service,booking,payment,facility,staff,other'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ], [
            'venue_id.required' => 'Vui lòng chọn cụm sân cần liên hệ.',
            'category.required' => 'Vui lòng chọn nhóm vấn đề.',
            'subject.required' => 'Vui lòng nhập tiêu đề.',
            'message.required' => 'Vui lòng mô tả nội dung cần hỗ trợ.',
            'message.min' => 'Nội dung cần có ít nhất 10 ký tự.',
        ]);

        $venue = Venue::query()->where('is_active', true)->findOrFail($validated['venue_id']);

        DB::transaction(function () use ($request, $validated, $venue): void {
            $complaint = VenueComplaint::create([
                ...$validated,
                'user_id' => $request->user()->id,
                'venue_id' => $venue->id,
                'status' => 'open',
            ]);
            VenueComplaintHistory::create([
                'venue_complaint_id' => $complaint->id,
                'actor_user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => 'open',
                'response' => null,
            ]);

            $venueAdminIds = DB::table('role_user')
                ->join('roles', 'roles.id', '=', 'role_user.role_id')
                ->join('users', 'users.id', '=', 'role_user.user_id')
                ->where('roles.name', 'admin')
                ->where('role_user.venue_id', $venue->id)
                ->where('users.is_active', true)
                ->pluck('users.id');

            $superAdminIds = User::query()
                ->where('role', 'super_admin')
                ->where('is_active', true)
                ->pluck('id');

            $recipients = $venueAdminIds
                ->mapWithKeys(fn ($id) => [(int) $id => 'venue_admin'])
                ->union($superAdminIds->mapWithKeys(fn ($id) => [(int) $id => 'super_admin']));

            foreach ($recipients as $userId => $recipientType) {
                $complaint->recipients()->create([
                    'user_id' => $userId,
                    'recipient_type' => $recipientType,
                ]);
            }
        });

        return back()->with('success', 'Yêu cầu của bạn đã được gửi đến quản trị viên cụm sân và quản trị viên tổng.');
    }
}
