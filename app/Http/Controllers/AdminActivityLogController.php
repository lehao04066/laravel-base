<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'venue_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $venueIds = $this->accessibleVenueIds();
        $venues = $this->accessibleVenues()->orderBy('name')->get(['id', 'name']);

        if (! empty($filters['venue_id']) && ! in_array((int) $filters['venue_id'], $venueIds, true)) {
            abort(404);
        }

        $logs = ActivityLog::query()
            ->with(['actor', 'venue'])
            ->where(function ($query) use ($venueIds): void {
                $query->whereIn('venue_id', $venueIds);
                if (auth()->user()->isSuperAdmin()) {
                    $query->orWhereNull('venue_id');
                }
            })
            ->when(isset($filters['venue_id']), fn ($query) => $query->where('venue_id', $filters['venue_id']))
            ->when(isset($filters['action']), fn ($query) => $query->where('action', $filters['action']))
            ->when(isset($filters['from']), fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.activity-logs', compact('logs', 'venues', 'filters'));
    }
}
