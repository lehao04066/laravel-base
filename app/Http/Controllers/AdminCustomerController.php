<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;

class AdminCustomerController extends Controller
{
    public function show(Request $request, User $customer)
    {
        $venueIds = $this->authorizeCustomer($request, $customer);

        $bookings = Booking::with(['venue', 'items.court'])
            ->where('user_id', $customer->id)
            ->whereIn('venue_id', $venueIds)
            ->latest('booking_date')
            ->paginate(15);
        $noShowCount = Booking::where('user_id', $customer->id)->whereIn('venue_id', $venueIds)->where('status', 'no_show')->count();
        $notes = $customer->customerNotes()->with(['author', 'venue'])
            ->where(function ($query) use ($request, $venueIds): void {
                if ($request->user()->isSuperAdmin()) {
                    $query->whereNull('venue_id')->orWhereIn('venue_id', $venueIds);

                    return;
                }

                $query->whereIn('venue_id', $venueIds);
            })
            ->latest()->get();
        $venues = $this->accessibleVenues()->orderBy('name')->get();

        return view('admin.customer', compact('customer', 'bookings', 'noShowCount', 'notes', 'venues'));
    }

    public function storeNote(Request $request, User $customer)
    {
        $this->authorizeCustomer($request, $customer);
        $data = $request->validate([
            'venue_id' => ['required', 'integer'],
            'note' => ['required', 'string', 'max:1000'],
        ]);
        $this->authorizeVenue((int) $data['venue_id']);

        $customer->customerNotes()->create($data + ['created_by_user_id' => $request->user()->id]);

        return back()->with('success', 'Đã lưu ghi chú khách hàng.');
    }

    /**
     * QTV sân chỉ xem được khách đã từng đặt tại cụm sân mình quản lý.
     *
     * @return array<int> Các cụm sân được xem dữ liệu.
     */
    private function authorizeCustomer(Request $request, User $customer): array
    {
        $venueIds = $this->accessibleVenueIds();
        abort_unless(
            $request->user()->isSuperAdmin()
                || $customer->bookings()->whereIn('venue_id', $venueIds)->exists()
                || $customer->recurringContracts()->whereIn('venue_id', $venueIds)->exists(),
            403,
            'Khách hàng này chưa từng đặt tại cụm sân của bạn.'
        );

        return $venueIds;
    }
}
