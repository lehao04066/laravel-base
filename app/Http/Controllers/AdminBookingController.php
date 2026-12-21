<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ActivityLog;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\Venue;
use App\Models\WalletAccount;
use App\Services\BookingNotifier;
use App\Services\BookingService;
use App\Services\CheckInService;
use App\Services\CourtAvailabilityService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminBookingController extends Controller
{
    protected BookingService $bookingService;

    protected CourtAvailabilityService $availabilityService;

    protected CheckInService $checkInService;

    public function __construct(
        BookingService $bookingService,
        CourtAvailabilityService $availabilityService,
        CheckInService $checkInService
    ) {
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
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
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
            ? Booking::with(['user', 'venue', 'items.court', 'services.product', 'statusHistories.user', 'refunds.paymentTransaction'])->findOrFail((int) $id)
            : Booking::with(['user', 'venue', 'items.court', 'services.product', 'statusHistories.user', 'refunds.paymentTransaction'])->where('booking_code', $id)->firstOrFail();
        $this->authorizeVenue((int) $booking->venue_id);
        $courts = $booking->venue->courts()->where('is_active', true)->orderBy('court_number')->get();
        $outstanding = $booking->outstandingAmount();

        return view('admin.bookings.show', compact('booking', 'courts', 'outstanding'));
    }

    public function reschedule(Request $request, int $id, BookingNotifier $notifier)
    {
        $booking = Booking::findOrFail($id);
        $this->authorizeVenue((int) $booking->venue_id);

        $data = $request->validate([
            'court_id' => ['required', 'integer'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'booking_date.after_or_equal' => 'Không thể đổi sang ngày trong quá khứ.',
        ]);

        $oldItem = $booking->items()->with('court')->first();
        $beforeSchedule = [
            'booking_date' => $booking->booking_date->toDateString(),
            'court' => $oldItem?->court?->name,
            'start_time' => $oldItem?->start_time,
            'end_time' => $oldItem?->end_time,
            'final_amount' => (float) $booking->final_amount,
        ];

        try {
            $booking = $this->bookingService->reschedule(
                $booking,
                $request->user(),
                (int) $data['court_id'],
                $data['booking_date'],
                $data['start_time'],
                $data['admin_note'] ?? null
            );
        } catch (Exception $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $newItem = $booking->items->first();
        ActivityLog::record($request->user(), (int) $booking->venue_id, 'booking.rescheduled', $booking,
            "Đổi lịch đơn {$booking->booking_code}.", $beforeSchedule, [
                'booking_date' => $booking->booking_date->toDateString(),
                'court' => $newItem?->court?->name,
                'start_time' => $newItem?->start_time,
                'end_time' => $newItem?->end_time,
                'final_amount' => (float) $booking->final_amount,
            ]);

        $item = $booking->items->first();
        $difference = round((float) $booking->final_amount - $beforeSchedule['final_amount'], 2);
        $priceNotice = $difference === 0.0 ? '' : ' Tổng tiền '.($difference > 0 ? 'tăng ' : 'giảm ')
            .number_format(abs($difference), 0, ',', '.').' đ. Còn phải trả '
            .number_format($booking->outstandingAmount(), 0, ',', '.').' đ.';
        $notifier->toCustomer($booking, 'booking_rescheduled', "Đơn {$booking->booking_code} đã được đổi sang {$item->court->name}, "
            .substr($item->start_time, 0, 5).'-'.substr($item->end_time, 0, 5).' ngày '.$booking->booking_date->format('d/m/Y').'.'.$priceNotice);

        return back()->with('success', 'Đã đổi lịch và gửi thông báo cho khách.'.$priceNotice);
    }

    public function updateNote(Request $request, int $id)
    {
        $booking = Booking::findOrFail($id);
        $this->authorizeVenue((int) $booking->venue_id);

        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);
        $booking->update(['admin_note' => $data['admin_note']]);

        return back()->with('success', 'Đã lưu ghi chú của đơn.');
    }

    public function noShow(Request $request, int $id)
    {
        $booking = Booking::with('items')->findOrFail($id);
        $this->authorizeVenue((int) $booking->venue_id);

        try {
            $this->bookingService->markNoShow($booking, $request->user());
        } catch (Exception $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã ghi nhận khách không đến.');
    }

    public function recordPayment(Request $request, int $id)
    {
        $booking = Booking::findOrFail($id);
        $this->authorizeVenue((int) $booking->venue_id);

        $data = $request->validate([
            'request_id' => ['nullable', 'uuid'],
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'in:cash,transfer'],
        ]);

        try {
            $this->bookingService->recordPayment($booking, $request->user(), (float) $data['amount'], $data['method'], $data['request_id'] ?? null);
        } catch (Exception $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $outstanding = $booking->fresh()->outstandingAmount();

        return back()->with('success', 'Đã ghi nhận khoản thu. Còn nợ: '.number_format($outstanding, 0, ',', '.').' đ.');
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

    public function complete(Request $request, string|int $id)
    {
        $booking = Booking::findOrFail((int) $id);
        $this->authorizeVenue((int) $booking->venue_id);

        try {
            DB::transaction(function () use ($booking, $request): void {
                $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($lockedBooking->status !== 'checked_in') {
                    throw new \DomainException('Chỉ có thể hoàn tất đơn đã check-in.');
                }

                if ($lockedBooking->outstandingAmount() > 0) {
                    throw new \DomainException('Đơn vẫn còn khoản chưa thanh toán. Vui lòng ghi nhận đủ tiền trước.');
                }

                $lockedBooking->update(['status' => 'completed']);
                $lockedBooking->statusHistories()->create([
                    'old_status' => 'checked_in',
                    'new_status' => 'completed',
                    'changed_by_user_id' => $request->user()->id,
                    'reason' => 'Admin hoàn tất đơn sau khi khách đã sử dụng sân.',
                ]);
            });
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã hoàn tất đơn. Khách hàng có thể gửi đánh giá.');
    }

    public function cancel(Request $request, string|int $id, BookingNotifier $notifier)
    {
        $booking = is_numeric($id)
            ? Booking::findOrFail((int) $id)
            : Booking::where('booking_code', $id)->firstOrFail();
        $this->authorizeVenue((int) $booking->venue_id);

        $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = $request->input('reason') ?: $request->input('cancellation_reason') ?: 'Quản trị viên hủy đơn';
        $before = ['status' => $booking->status, 'payment_status' => $booking->payment_status];

        $result = $this->bookingService->cancelBooking(
            $booking,
            auth()->user(),
            'Admin hủy: '.$reason
        );

        if ($result['success']) {
            $booking->refresh();
            ActivityLog::record($request->user(), (int) $booking->venue_id, 'booking.cancelled', $booking,
                "Hủy đơn {$booking->booking_code}: {$reason}.", $before,
                ['status' => $booking->status, 'payment_status' => $booking->payment_status]);
            $notifier->toCustomer($booking, 'booking_cancelled', "Đơn {$booking->booking_code} đã bị cụm sân hủy. Lý do: {$reason}");

            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function approveRefund(Refund $refund)
    {
        $refund->load('booking');
        $this->authorizeVenue((int) $refund->booking->venue_id);

        $changed = Refund::whereKey($refund->id)->where('status', 'pending')->update([
            'status' => 'approved',
            'approved_by_user_id' => auth()->id(),
            'approved_at' => now(),
            'rejected_by_user_id' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ]);
        if (! $changed) {
            return back()->with('error', 'Chỉ có thể duyệt yêu cầu hoàn tiền đang chờ xử lý.');
        }
        ActivityLog::record(auth()->user(), (int) $refund->booking->venue_id, 'refund.approved', $refund,
            "Duyệt yêu cầu hoàn tiền #{$refund->id} cho đơn {$refund->booking->booking_code}.", ['status' => 'pending'], ['status' => 'approved', 'amount' => (float) $refund->amount]);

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

        $changed = Refund::whereKey($refund->id)->where('status', 'pending')->update([
            'status' => 'rejected',
            'rejected_by_user_id' => auth()->id(),
            'rejected_at' => now(),
            'rejection_reason' => $data['reason'],
        ]);
        if (! $changed) {
            return back()->with('error', 'Chỉ có thể từ chối yêu cầu hoàn tiền đang chờ xử lý.');
        }
        ActivityLog::record($request->user(), (int) $refund->booking->venue_id, 'refund.rejected', $refund,
            "Từ chối yêu cầu hoàn tiền #{$refund->id} cho đơn {$refund->booking->booking_code}.", ['status' => 'pending'], ['status' => 'rejected', 'reason' => $data['reason']]);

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
                if (! $wallet) {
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
            ActivityLog::record(auth()->user(), (int) $lockedRefund->booking->venue_id, 'refund.processed', $lockedRefund,
                "Xử lý hoàn tiền #{$lockedRefund->id} cho đơn {$lockedRefund->booking->booking_code}.",
                ['status' => 'approved'], ['status' => 'processed', 'amount' => (float) $lockedRefund->amount]);
        });

        return back()->with('success', 'Đã đánh dấu hoàn tiền thành công.');
    }

    public function confirmPayment(Request $request, string|int $id)
    {
        $confirmed = DB::transaction(function () use ($id, $request) {
            $booking = Booking::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeVenue((int) $booking->venue_id);
            if ($booking->payment_status === 'paid') {
                return true;
            }
            if ($booking->status === 'cancelled' || ! in_array($booking->payment_method, ['vietqr', 'cash', 'pay_at_venue'], true)) {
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
                if ($remaining <= 0) {
                    abort(422, 'Đơn đã thanh toán đủ.');
                }
                $payment = PaymentTransaction::create([
                    'transaction_code' => 'GS'.$booking->id.'-'.Str::upper(Str::random(12)),
                    'booking_id' => $booking->id,
                    'user_id' => $booking->user_id ?? $request->user()->id,
                    'gateway' => $booking->payment_method === 'pay_at_venue' ? 'cash' : $booking->payment_method,
                    'payment_phase' => 'balance',
                    'amount' => $remaining,
                    'currency' => 'VND',
                    'status' => 'pending',
                ]);
            }
            PaymentTransaction::where('booking_id', $booking->id)
                ->where('gateway', 'vnpay')->where('status', 'pending')
                ->update(['status' => 'cancelled']);
            $payment->update(['status' => 'succeeded', 'received_by_user_id' => $request->user()->id, 'paid_at' => now()]);
            $paidTotal = (float) PaymentTransaction::where('booking_id', $booking->id)->where('status', 'succeeded')->sum('amount');
            $fullyPaid = $paidTotal >= (float) $booking->final_amount;
            $booking->update(['payment_status' => $fullyPaid ? 'paid' : 'partially_paid', 'status' => $booking->status === 'pending_payment' ? 'confirmed' : $booking->status]);

            if ($fullyPaid) {
                $this->bookingService->issueInvoice($booking, $payment);
            }

            return true;
        });

        if (! $confirmed) {
            return back()->with('error', 'Khung giờ của đơn đang bị trùng với một booking khác. Chưa xác nhận thanh toán; vui lòng kiểm tra đơn và xử lý khoản tiền đã nhận.');
        }

        return back()->with('success', 'Đã xác nhận khoản thanh toán.');
    }
}
