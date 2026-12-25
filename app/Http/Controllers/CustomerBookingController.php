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

        return view('customer.my_bookings', compact('bookings', 'tab', 'upcomingCount', 'completedCount', 'cancelledCount', 'allCount'));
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
        $cancellationPolicy = $this->bookingService->cancellationPolicy($booking, customerCancellation: true);

        return view('customer.booking_detail', compact('booking', 'paymentTransaction', 'paidAmount', 'refundedAmount', 'remainingAmount', 'pendingGateway', 'pendingPaymentAmount', 'pendingPaymentPhase', 'holdExpiresAt', 'holdExpired', 'cancellationPolicy', 'paymentGateways'));
    }

    public function rescheduleForm(string|int $id)
    {
        $booking = Booking::with(['items.court', 'venue'])
            ->where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (! in_array($booking->status, ['pending_payment', 'confirmed'], true) || $booking->items->count() !== 1) {
            return redirect()->route('my-bookings.show', $booking->booking_code)
                ->with('error', 'Đơn này không thể đổi lịch. Chỉ hỗ trợ đơn đang chờ thanh toán hoặc đã xác nhận có một khung giờ.');
        }

        $currentItem = $booking->items->first();

        return view('customer.reschedule_booking', [
            'booking' => $booking,
            'currentItem' => $currentItem,
            'availabilityUrl' => route('my-bookings.reschedule-options', $booking->booking_code),
        ]);
    }

    public function rescheduleOptions(Request $request, string|int $id)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'date.required' => 'Vui lòng chọn ngày muốn đổi.',
            'date.date' => 'Ngày muốn đổi không hợp lệ.',
            'date.after_or_equal' => 'Không thể chọn ngày trong quá khứ.',
        ]);

        $booking = Booking::with('items')
            ->where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();
        if (! in_array($booking->status, ['pending_payment', 'confirmed'], true) || $booking->items->count() !== 1) {
            return response()->json(['message' => 'Đơn này không còn đủ điều kiện đổi lịch.'], 422);
        }

        return response()->json([
            'options' => $this->bookingService->availableRescheduleSlots($booking, $data['date']),
        ]);
    }

    public function reschedule(Request $request, string|int $id, BookingNotifier $notifier)
    {
        $booking = Booking::with(['items.court', 'venue'])
            ->where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (! in_array($booking->status, ['pending_payment', 'confirmed'], true) || $booking->items->count() !== 1) {
            return back()->with('error', 'Đơn này không còn đủ điều kiện đổi lịch.');
        }

        $data = $request->validate([
            'court_id' => ['required', 'integer', 'min:1'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'booking_date.after_or_equal' => 'Không thể đổi sang ngày trong quá khứ.',
            'start_time.date_format' => 'Vui lòng chọn một khung giờ đang trống.',
            'reason.max' => 'Lý do đổi lịch không được vượt quá 255 ký tự.',
        ]);

        $beforeAmount = (float) $booking->final_amount;
        try {
            $booking = $this->bookingService->reschedule(
                $booking,
                $request->user(),
                (int) $data['court_id'],
                $data['booking_date'],
                $data['start_time'],
                $data['reason'] ?? null,
                'Khách hàng',
                false
            );
        } catch (Exception $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $item = $booking->items->first();
        $priceDifference = round((float) $booking->final_amount - $beforeAmount, 2);
        $priceNotice = $priceDifference === 0.0 ? '' : ' Tổng tiền '.($priceDifference > 0 ? 'tăng ' : 'giảm ')
            .number_format(abs($priceDifference), 0, ',', '.').' đ.';
        $reason = trim((string) ($data['reason'] ?? ''));
        $notifier->toVenueAdmins(
            $booking,
            'booking_rescheduled_by_customer',
            "Khách đã đổi đơn {$booking->booking_code} sang {$item->court->name}, "
                .substr($item->start_time, 0, 5).'-'.substr($item->end_time, 0, 5)
                .' ngày '.$booking->booking_date->format('d/m/Y').($reason !== '' ? ". Lý do: {$reason}" : '').$priceNotice
        );

        return redirect()->route('my-bookings.show', $booking->booking_code)
            ->with('success', 'Đã đổi lịch thành công. Giá và tình trạng thanh toán của đơn đã được cập nhật.'.$priceNotice);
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
            $result = $this->bookingService->cancelBooking($booking, Auth::user(), 'Khách hàng hủy: '.$request->reason, customerCancellation: true);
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
