<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Services\BookingNotifier;
use App\Services\BookingService;
use App\Services\PlatformPaymentSettings;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerBookingController extends Controller
{
    protected BookingService $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $tab = $request->query('tab', 'upcoming');

        $query = Booking::with([
            'items.court',
            'venue',
            'paymentTransactions' => fn ($payments) => $payments
                ->where('status', 'succeeded')
                ->orderBy('paid_at'),
        ])
            ->where('user_id', $user->id)
            ->latest();

        if ($tab === 'upcoming') {
            $query->where('status', 'confirmed');
        } elseif ($tab === 'completed') {
            $query->whereIn('status', ['checked_in', 'completed']);
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        $bookings = $query->paginate(10)->withQueryString();
        $bookings->getCollection()->transform(function (Booking $booking): Booking {
            $booking->setAttribute('cancellation_policy', $this->bookingService->cancellationPolicy($booking));
            $booking->setAttribute('paid_amount', (float) $booking->paymentTransactions->sum('amount'));

            return $booking;
        });

        // Counts for tabs
        $upcomingCount = Booking::where('user_id', $user->id)->where('status', 'confirmed')->count();
        $completedCount = Booking::where('user_id', $user->id)->whereIn('status', ['checked_in', 'completed'])->count();
        $cancelledCount = Booking::where('user_id', $user->id)->where('status', 'cancelled')->count();
        $allCount = Booking::where('user_id', $user->id)->count();

        // Thông báo khi QTV sân đổi / hủy đơn của khách
        $notifications = $user->notifications()->latest()->limit(5)->get();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('customer.my_bookings', compact('bookings', 'tab', 'upcomingCount', 'completedCount', 'cancelledCount', 'allCount', 'notifications'));
    }

    public function show(string|int $id)
    {
        // Enforce that client can ONLY see their own booking
        $booking = Booking::with(['items.court', 'services.product', 'venue', 'statusHistories.user', 'review.reply', 'invoice', 'refunds', 'paymentTransactions'])
            ->where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($booking->payment_status === 'paid' && ! $booking->invoice) {
            $booking->setRelation('invoice', $this->bookingService->issueInvoice($booking));
        }

        $paymentTransaction = PaymentTransaction::where('booking_id', $booking->id)
            ->where('status', 'pending')->where('gateway', 'vietqr')->latest('id')->first();
        $paidAmount = (float) PaymentTransaction::where('booking_id', $booking->id)->where('status', 'succeeded')->sum('amount');
        $refundedAmount = (float) $booking->refunds->where('status', 'processed')->sum('amount');
        $remainingAmount = max(0, (float) $booking->final_amount - $paidAmount);
        $pendingPayment = PaymentTransaction::where('booking_id', $booking->id)
            ->whereIn('status', ['pending', 'processing'])->latest('id')->first();
        $pendingGateway = $pendingPayment?->gateway;
        $pendingPaymentAmount = $pendingPayment ? (float) $pendingPayment->amount : null;
        $pendingPaymentPhase = $pendingPayment?->payment_phase;
        $paymentGateways = collect(PlatformPaymentSettings::ONLINE_GATEWAYS)
            ->mapWithKeys(fn (string $gateway) => [$gateway => PlatformPaymentSettings::gatewayEnabled($gateway)])->all();
        $holdExpiresAt = $booking->status === 'pending_payment'
            ? $booking->created_at->copy()->addMinutes((int) config('booking.payment_hold_minutes', 3))
            : null;
        $holdExpired = $holdExpiresAt?->isPast() ?? false;
        $cancellationPolicy = $this->bookingService->cancellationPolicy($booking);

        return view('customer.booking_detail', compact('booking', 'paymentTransaction', 'paidAmount', 'refundedAmount', 'remainingAmount', 'pendingGateway', 'pendingPaymentAmount', 'pendingPaymentPhase', 'holdExpiresAt', 'holdExpired', 'cancellationPolicy', 'paymentGateways'));
    }

    public function invoice(string|int $id)
    {
        $booking = Booking::with([
            'user',
            'venue',
            'items.court',
            'services.product',
            'invoice.paymentTransaction',
        ])
            ->where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($booking->payment_status === 'paid' && ! $booking->invoice) {
            $booking->setRelation('invoice', $this->bookingService->issueInvoice($booking));
        }

        abort_unless($booking->payment_status === 'paid' && $booking->invoice?->status === 'paid', 404);

        $paidAmount = (float) $booking->paymentTransactions()
            ->where('status', 'succeeded')
            ->sum('amount');

        return view('customer.invoice', compact('booking', 'paidAmount'));
    }

    public function submitReview(Request $request, string|int $id)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao.',
            'comment.required' => 'Vui lòng nhập nội dung đánh giá.',
            'comment.min' => 'Nội dung đánh giá phải có ít nhất 5 ký tự.',
            'comment.max' => 'Nội dung đánh giá không được vượt quá 1.000 ký tự.',
        ]);

        return DB::transaction(function () use ($id, $data) {
            $booking = Booking::where(is_numeric($id) ? 'id' : 'booking_code', $id)
                ->where('user_id', Auth::id())->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'completed') {
                return back()->with('error', 'Bạn chỉ có thể đánh giá sau khi đã chơi xong.');
            }
            if ($booking->review()->exists()) {
                return back()->with('error', 'Đơn này đã được đánh giá.');
            }
            $booking->review()->create(['user_id' => Auth::id(), 'venue_id' => $booking->venue_id,
                'rating' => $data['rating'], 'comment' => $data['comment'], 'is_approved' => false]);

            return back()->with('success', 'Đã gửi đánh giá. Đánh giá sẽ hiển thị sau khi được duyệt.');
        });
    }

    public function qr(string|int $id)
    {
        $booking = Booking::where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', Auth::id())
            ->where('payment_status', 'paid')
            ->where('status', 'confirmed')
            ->whereNotNull('check_in_token')
            ->firstOrFail();

        $result = (new PngWriter)->write(new QrCode(
            data: $booking->check_in_token,
            size: 260,
            margin: 12,
        ));

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function cancel(string|int $id, Request $request, BookingNotifier $notifier)
    {
        $booking = Booking::where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Vui lòng nhập lý do hủy đặt sân.',
        ]);

        try {
            $result = $this->bookingService->cancelBooking($booking, Auth::user(), 'Khách hàng hủy: '.$request->reason);
        } catch (Exception $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($result['success']) {
            $notifier->toVenueAdmins($booking, 'booking_cancelled', "Khách đã hủy đơn {$booking->booking_code}: {$request->reason}");

            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }
}
