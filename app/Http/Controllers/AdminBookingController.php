<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Venue;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\WalletAccount;
use App\Services\BookingService;
use App\Services\CheckInService;
use App\Services\CourtAvailabilityService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    protected BookingService $bookingService;
    protected CourtAvailabilityService $availabilityService;
    protected CheckInService $checkInService;

    public function __construct(
        BookingService $bookingService,
        CourtAvailabilityService $availabilityService,
        CheckInService $checkInService
    )
    {
        $this->bookingService = $bookingService;
        $this->availabilityService = $availabilityService;
        $this->checkInService = $checkInService;
    }

    public function index(Request $request)
    {
        $venueIds = $this->accessibleVenueIds();
        $query = Booking::whereIn('venue_id', $venueIds)->with(['user', 'venue', 'items.court'])->latest();

        // Filter by date
        if ($request->filled('date')) {
            $query->whereDate('booking_date', $request->date);
        }

        // Filter by status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by venue
        if ($request->filled('venue_id') && $request->venue_id !== 'all') {
            $query->where('venue_id', $request->venue_id);
        }

        // Search by code, customer name, phone
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('booking_code', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")
                          ->orWhere('phone', 'like', "%{$q}%")
                          ->orWhere('email', 'like', "%{$q}%");
                    });
            });
        }

        $bookings = $query->paginate(15)->withQueryString();
        $venues = Venue::whereIn('id', $venueIds)->get();

        // Summary counts
        $totalCount = Booking::whereIn('venue_id', $venueIds)->count();
        $confirmedCount = Booking::whereIn('venue_id', $venueIds)->where('status', 'confirmed')->count();
        $cancelledCount = Booking::whereIn('venue_id', $venueIds)->where('status', 'cancelled')->count();
        $todayBookingsCount = Booking::whereIn('venue_id', $venueIds)->whereDate('booking_date', Carbon::today())->count();

        return view('admin.bookings.index', compact(
            'bookings',
            'venues',
            'totalCount',
            'confirmedCount',
            'cancelledCount',
            'todayBookingsCount'
        ));
    }

    public function show(string|int $id)
    {
        $booking = is_numeric($id)
            ? Booking::with(['user', 'venue', 'items.court', 'statusHistories.user', 'refunds.paymentTransaction'])->findOrFail((int) $id)
            : Booking::with(['user', 'venue', 'items.court', 'statusHistories.user', 'refunds.paymentTransaction'])->where('booking_code', $id)->firstOrFail();
        $this->authorizeVenue((int) $booking->venue_id);

        return view('admin.bookings.show', compact('booking'));
    }

    public function checkIn(Request $request, string|int $id)
    {
        $booking = Booking::with(['items', 'user', 'venue'])->findOrFail((int) $id);
        $this->authorizeVenue((int) $booking->venue_id);

        $result = $this->checkInService->verifyAndCheckIn(
            $booking->booking_code,
            $request->user()->id,
            'admin_manual'
        );

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function cancel(Request $request, string|int $id)
    {
        $booking = is_numeric($id) 
            ? Booking::findOrFail((int) $id) 
            : Booking::where('booking_code', $id)->firstOrFail();
        $this->authorizeVenue((int) $booking->venue_id);

        $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = $request->input('reason') ?: $request->input('cancellation_reason') ?: 'Quản trị viên hủy đơn';

        $result = $this->bookingService->cancelBooking(
            $booking,
            auth()->user(),
            'Admin hủy: ' . $reason
        );

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function approveRefund(Refund $refund)
    {
        $refund->load('booking');
        $this->authorizeVenue((int) $refund->booking->venue_id);

        if ($refund->status !== 'pending') {
            return back()->with('error', 'Chỉ có thể duyệt yêu cầu hoàn tiền đang chờ xử lý.');
        }

        $refund->update([
            'status' => 'approved',
            'approved_by_user_id' => auth()->id(),
            'approved_at' => now(),
            'rejected_by_user_id' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ]);

        return back()->with('success', 'Đã duyệt yêu cầu hoàn tiền.');
    }

    public function rejectRefund(Request $request, Refund $refund)
    {
        $refund->load('booking');
        $this->authorizeVenue((int) $refund->booking->venue_id);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Vui lòng nhập lý do từ chối hoàn tiền.',
        ]);

        if ($refund->status !== 'pending') {
            return back()->with('error', 'Chỉ có thể từ chối yêu cầu hoàn tiền đang chờ xử lý.');
        }

        $refund->update([
            'status' => 'rejected',
            'rejected_by_user_id' => auth()->id(),
            'rejected_at' => now(),
            'rejection_reason' => $data['reason'],
        ]);

        return back()->with('success', 'Đã từ chối yêu cầu hoàn tiền.');
    }

    public function processRefund(Refund $refund)
    {
        $refund->load(['booking', 'paymentTransaction']);
        $this->authorizeVenue((int) $refund->booking->venue_id);

        if ($refund->status !== 'approved') {
            return back()->with('error', 'Chỉ có thể xử lý yêu cầu hoàn tiền đã được duyệt.');
        }

        DB::transaction(function () use ($refund): void {
            $lockedRefund = Refund::with('paymentTransaction')->whereKey($refund->id)->lockForUpdate()->firstOrFail();
            if ($lockedRefund->status !== 'approved') {
                abort(422, 'Yêu cầu hoàn tiền đã được xử lý hoặc không còn ở trạng thái đã duyệt.');
            }

            $payment = $lockedRefund->paymentTransaction;
            if ($payment?->gateway === 'wallet') {
                $wallet = WalletAccount::where('user_id', $payment->user_id)->lockForUpdate()->first();
                if (!$wallet) {
                    abort(422, 'Không tìm thấy ví GoSport để hoàn tiền.');
                }

                $balanceAfter = (float) $wallet->balance + (float) $lockedRefund->amount;
                $wallet->update(['balance' => $balanceAfter]);
                $wallet->ledgerEntries()->create([
                    'type' => 'refund',
                    'amount' => $lockedRefund->amount,
                    'balance_after' => $balanceAfter,
                    'description' => 'Hoàn tiền đơn đặt sân '.$lockedRefund->booking_id,
                    'reference_id' => 'REFUND-'.$lockedRefund->id,
                ]);
            }

            $lockedRefund->update([
                'status' => 'processed',
                'processed_by_user_id' => auth()->id(),
                'processed_at' => now(),
            ]);
        });

        return back()->with('success', 'Đã đánh dấu hoàn tiền thành công.');
    }

    public function confirmPayment(Request $request, string|int $id)
    {
        $confirmed = DB::transaction(function () use ($id, $request) {
            $booking = Booking::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeVenue((int) $booking->venue_id);
            if ($booking->payment_status === 'paid') return true;
            if ($booking->status === 'cancelled' || ! in_array($booking->payment_method, ['vietqr', 'cash'], true)) {
                abort(422, 'Đơn không đủ điều kiện xác nhận thanh toán.');
            }

            if (! $this->availabilityService->lockBookingCourtsAndCheckConflicts($booking)) {
                return false;
            }

            $payment = PaymentTransaction::where('booking_id', $booking->id)
                ->whereIn('gateway', ['vietqr', 'cash'])->where('status', 'pending')->latest('id')->lockForUpdate()->first();
            if (! $payment) {
                $paidSoFar = (float) PaymentTransaction::where('booking_id', $booking->id)->where('status', 'succeeded')->sum('amount');
                $remaining = max(0, (float) $booking->final_amount - $paidSoFar);
                if ($remaining <= 0) abort(422, 'Đơn đã thanh toán đủ.');
                $payment = PaymentTransaction::create([
                    'transaction_code' => 'GS'.$booking->id.'-'.Str::upper(Str::random(12)),
                    'booking_id' => $booking->id,
                    'user_id' => $booking->user_id ?? $request->user()->id,
                    'gateway' => $booking->payment_method,
                    'payment_phase' => 'balance',
                    'amount' => $remaining,
                    'currency' => 'VND',
                    'status' => 'pending',
                ]);
            }
            PaymentTransaction::where('booking_id', $booking->id)
                ->where('gateway', 'vnpay')->where('status', 'pending')
                ->update(['status' => 'cancelled']);
            $payment->update(['status' => 'succeeded', 'paid_at' => now()]);
            $paidTotal = (float) PaymentTransaction::where('booking_id', $booking->id)->where('status', 'succeeded')->sum('amount');
            $fullyPaid = $paidTotal >= (float) $booking->final_amount;
            $booking->update(['payment_status' => $fullyPaid ? 'paid' : 'partially_paid', 'status' => 'confirmed']);

            if ($fullyPaid) DB::table('invoices')->insertOrIgnore([
                'invoice_code' => 'INV-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
                'booking_id' => $booking->id,
                'payment_transaction_id' => $payment->id,
                'customer_name' => $booking->customer_name ?? $booking->user?->name,
                'customer_phone' => $booking->customer_phone ?? $booking->user?->phone,
                'subtotal' => $booking->total_amount,
                'tax_amount' => 0,
                'total' => $booking->final_amount,
                'payment_method' => $booking->payment_method,
                'status' => 'paid',
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return true;
        });

        if (! $confirmed) {
            return back()->with('error', 'Khung giờ của đơn đang bị trùng với một booking khác. Chưa xác nhận thanh toán; vui lòng kiểm tra đơn và xử lý khoản tiền đã nhận.');
        }

        return back()->with('success', 'Đã xác nhận khoản thanh toán.');
    }

}
