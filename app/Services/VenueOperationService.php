<?php

namespace App\Services;

use App\Models\Booking;
use App\Support\CourtTime;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueOperationPlan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VenueOperationService
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function scheduleVenueAction(
        Venue $venue,
        string $action,
        Carbon $effectiveAt,
        string $reason,
        User $user,
        ?Carbon $restoreAt = null
    ): VenueOperationPlan {
        $this->assertAction($action);
        $this->assertNoPendingPlan((int) $venue->id, null);

        $plan = VenueOperationPlan::create([
            'venue_id' => $venue->id,
            'action' => $action,
            'effective_at' => $effectiveAt,
            'restore_at' => $restoreAt,
            'reason' => $reason,
            'cancel_bookings' => true,
            'status' => 'pending',
            'created_by_user_id' => $user->id,
        ]);

        // Stop new bookings immediately while existing bookings follow the plan.
        $venue->update(['is_active' => false]);

        return $plan;
    }

    public function scheduleCourtAction(
        Court $court,
        string $action,
        Carbon $effectiveAt,
        string $reason,
        User $user,
        ?Carbon $restoreAt = null
    ): VenueOperationPlan {
        $this->assertAction($action);
        $this->assertNoPendingPlan((int) $court->venue_id, (int) $court->id);

        $plan = VenueOperationPlan::create([
            'venue_id' => $court->venue_id,
            'court_id' => $court->id,
            'action' => $action,
            'effective_at' => $effectiveAt,
            'restore_at' => $restoreAt,
            'reason' => $reason,
            'cancel_bookings' => true,
            'status' => 'pending',
            'created_by_user_id' => $user->id,
        ]);

        // Stop new bookings immediately while existing bookings follow the plan.
        $court->update(['is_active' => false]);

        return $plan;
    }

    public function reactivateVenue(Venue $venue): void
    {
        $this->cancelPendingPlans((int) $venue->id, null);
        $this->cancelScheduledRestorations((int) $venue->id, null);
        $venue->update(['is_active' => true]);
    }

    public function reactivateCourt(Court $court): void
    {
        $this->cancelPendingPlans((int) $court->venue_id, (int) $court->id);
        $this->cancelScheduledRestorations((int) $court->venue_id, (int) $court->id);
        $court->update(['is_active' => true]);
    }

    public function executeDuePlans(int $limit = 100): int
    {
        $plans = VenueOperationPlan::query()
            ->where('status', 'pending')
            ->where('effective_at', '<=', now())
            ->orderBy('effective_at')
            ->limit($limit)
            ->get();
        $executed = 0;

        foreach ($plans as $plan) {
            if ($this->executePlan($plan)) {
                $executed++;
            }
        }

        $executed += $this->restoreDueTargets($limit);

        return $executed;
    }

    private function restoreDueTargets(int $limit): int
    {
        $plans = VenueOperationPlan::query()
            ->where('status', 'executed')
            ->where('action', 'deactivate')
            ->whereNotNull('restore_at')
            ->where('restore_at', '<=', now())
            ->orderBy('restore_at')
            ->limit($limit)
            ->get();
        $restored = 0;

        foreach ($plans as $plan) {
            $restored += (int) DB::transaction(function () use ($plan): bool {
                $lockedPlan = VenueOperationPlan::whereKey($plan->id)->lockForUpdate()->first();
                if (! $lockedPlan || $lockedPlan->status !== 'executed' || ! $lockedPlan->restore_at?->lte(now())) {
                    return false;
                }

                if ($lockedPlan->court_id) {
                    $court = Court::withTrashed()->lockForUpdate()->find($lockedPlan->court_id);
                    if (! $court || $court->trashed()) {
                        $lockedPlan->update(['status' => 'cancelled']);

                        return false;
                    }
                    $court->update(['is_active' => true]);
                } else {
                    $venue = Venue::withTrashed()->lockForUpdate()->find($lockedPlan->venue_id);
                    if (! $venue || $venue->trashed()) {
                        $lockedPlan->update(['status' => 'cancelled']);

                        return false;
                    }
                    $venue->update(['is_active' => true]);
                }

                $lockedPlan->update(['status' => 'restored']);

                return true;
            });
        }

        return $restored;
    }

    public function executePlan(VenueOperationPlan $plan): bool
    {
        return DB::transaction(function () use ($plan): bool {
            $lockedPlan = VenueOperationPlan::whereKey($plan->id)->lockForUpdate()->first();
            if (! $lockedPlan || $lockedPlan->status !== 'pending' || $lockedPlan->effective_at->isFuture()) {
                return false;
            }

            $venue = $lockedPlan->venue_id
                ? Venue::withTrashed()->lockForUpdate()->find($lockedPlan->venue_id)
                : null;
            $court = $lockedPlan->court_id
                ? Court::withTrashed()->lockForUpdate()->find($lockedPlan->court_id)
                : null;

            if (! $venue || ($lockedPlan->court_id && ! $court)) {
                $lockedPlan->update(['status' => 'cancelled', 'executed_at' => now()]);

                return false;
            }

            $affectedBookingCount = 0;
            if ($lockedPlan->cancel_bookings) {
                $bookings = $this->affectedBookings($lockedPlan, $lockedPlan->effective_at);
                foreach ($bookings as $booking) {
                    $result = $this->bookingService->cancelBookingForVenueOperation(
                        $booking,
                        $lockedPlan->createdBy ?: User::query()->where('role', 'super_admin')->firstOrFail(),
                        'Theo kế hoạch '.($lockedPlan->action === 'delete' ? 'xoá' : 'ngưng hoạt động').' sân: '.$lockedPlan->reason
                    );
                    $affectedBookingCount += $result['success'] ? 1 : 0;
                }
            }

            if ($lockedPlan->action === 'delete') {
                if ($court) {
                    $court->delete();
                } elseif ($venue) {
                    $venue->courts()->update(['is_active' => false]);
                    $venue->delete();
                }
            } elseif ($court) {
                $court->update(['is_active' => false]);
            } else {
                $venue->update(['is_active' => false]);
            }

            $lockedPlan->update([
                'status' => 'executed',
                'affected_booking_count' => $affectedBookingCount,
                'executed_at' => now(),
            ]);

            return true;
        });
    }

    private function affectedBookings(VenueOperationPlan $plan, Carbon $from): Collection
    {
        $query = Booking::query()
            ->with(['items', 'paymentTransactions'])
            ->reservesCourt()
            ->whereHas('items', function ($query) use ($plan): void {
                if ($plan->court_id) {
                    $query->where('court_id', $plan->court_id);

                    return;
                }

                $query->whereHas('court', fn ($courtQuery) => $courtQuery->where('venue_id', $plan->venue_id));
            });

        return $query->get()->filter(function (Booking $booking) use ($from): bool {
            return $booking->items->contains(function ($item) use ($booking, $from): bool {
                $startsAt = CourtTime::at($booking->booking_date->toDateString(), (string) $item->start_time);
                $endsAt = CourtTime::at($booking->booking_date->toDateString(), (string) $item->end_time);

                return $startsAt->gt(now()) && $endsAt->gt($from);
            });
        });
    }

    private function assertAction(string $action): void
    {
        if (! in_array($action, ['deactivate', 'delete'], true)) {
            throw ValidationException::withMessages(['action' => 'Thao tác sân không hợp lệ.']);
        }
    }

    private function assertNoPendingPlan(int $venueId, ?int $courtId): void
    {
        $exists = VenueOperationPlan::query()
            ->where('status', 'pending')
            ->where('venue_id', $venueId)
            ->when($courtId, fn ($query) => $query->where('court_id', $courtId))
            ->when(! $courtId, fn ($query) => $query->whereNull('court_id'))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'effective_at' => 'Sân này đã có một kế hoạch đang chờ xử lý.',
            ]);
        }
    }

    private function cancelPendingPlans(int $venueId, ?int $courtId): void
    {
        VenueOperationPlan::query()
            ->where('status', 'pending')
            ->where('venue_id', $venueId)
            ->when($courtId, fn ($query) => $query->where('court_id', $courtId))
            ->when(! $courtId, fn ($query) => $query->whereNull('court_id'))
            ->update(['status' => 'cancelled']);
    }

    private function cancelScheduledRestorations(int $venueId, ?int $courtId): void
    {
        VenueOperationPlan::query()
            ->where('status', 'executed')
            ->where('action', 'deactivate')
            ->whereNotNull('restore_at')
            ->where('venue_id', $venueId)
            ->when($courtId, fn ($query) => $query->where('court_id', $courtId))
            ->when(! $courtId, fn ($query) => $query->whereNull('court_id'))
            ->update(['status' => 'cancelled']);
    }
}
