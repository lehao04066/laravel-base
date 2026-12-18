<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    public function inbox(Request $request)
    {
        $user = $request->user();

        return view('customer.notifications', [
            'notifications' => $user->notifications()->latest()->paginate(20),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $notifications = $this->notificationsForAccessibleVenues($request);

        return response()->json([
            'unread_count' => (clone $notifications)->whereNull('read_at')->count(),
            'items' => $notifications->latest()->limit(10)->get()->map(fn ($notification) => [
                'id' => $notification->id,
                'message' => $notification->data['message'] ?? '',
                'booking_id' => $notification->data['booking_id'] ?? null,
                'read' => $notification->read_at !== null,
                'time' => $notification->created_at->diffForHumans(),
            ]),
        ]);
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
        $query = $request->user()->notifications();
        if (! $request->user()->isSuperAdmin()) {
            $query->whereIn('data->venue_id', $this->accessibleVenueIds());
        }

        return $query;
    }
}
