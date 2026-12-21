<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    public function inbox(Request $request)
    {
        $user = $request->user();

        $notifications = $user->visibleNotifications();

        return view('customer.notifications', [
            'notifications' => (clone $notifications)->latest()->paginate(20),
            'unread' => (clone $notifications)->whereNull('read_at')->count(),
            'read' => (clone $notifications)->whereNotNull('read_at')->count(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $notifications = $this->notificationsForAccessibleVenues($request);

        return response()->json([
            'unread_count' => (clone $notifications)->whereNull('read_at')->count(),
            'read_count' => (clone $notifications)->whereNotNull('read_at')->count(),
            'items' => $notifications->latest()->limit(10)->get()->map(fn ($notification) => [
                'id' => $notification->id,
                'message' => $notification->data['message'] ?? '',
                'booking_id' => $notification->data['booking_id'] ?? null,
                'read' => $notification->read_at !== null,
                'time' => $notification->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function open(Request $request, string $id)
    {
        $notification = $request->user()->visibleNotifications()->whereKey($id)->firstOrFail();
        abort_unless(($notification->data['event'] ?? null) === 'booking_confirmed', 404);

        $booking = Booking::whereKey($notification->data['booking_id'] ?? null)
            ->where('user_id', $request->user()->id)->first();

        $notification->markAsRead();

        if (! $booking) {
            return redirect()->route('inbox')->with('error', 'Đơn đặt sân không còn khả dụng.');
        }

        return redirect()->route('my-bookings.show', $booking->booking_code);
    }

    public function markInboxRead(Request $request)
    {
        $request->user()->visibleNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function markAllRead(Request $request)
    {
        $this->notificationsForAccessibleVenues($request)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back();
    }

    /**
     * Admin notifications contain a venue scope. A manager whose assignment
     * was revoked must no longer see or mark that venue's notifications read.
     */
    private function notificationsForAccessibleVenues(Request $request)
    {
        return $request->user()->visibleNotifications();
    }
}
