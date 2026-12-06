<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Services\VnpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class VnpayController extends Controller
{
    public function __construct(private VnpayService $vnpay) {}

    public function create(string|int $id, Request $request)
    {
        $booking = Booking::where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', $request->user()->id)->firstOrFail();
        try {
            $returnUrl = route('vnpay.return');
            return redirect()->away($this->vnpay->createPaymentUrl($booking, $request->ip(), $returnUrl));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function return(Request $request)
    {
        $input = $request->query();
        $valid = $this->vnpay->verifySignature($input);
        $code = $valid ? $this->vnpay->processCallback($input, 'callback_received', $request->ip()) : '97';
        $refundRequested = false;
        if ($valid && in_array($code, ['00', '02'], true)) {
            $transactionId = PaymentTransaction::where('transaction_code', (string) ($input['vnp_TxnRef'] ?? ''))->value('id');
            $refundRequested = $transactionId && DB::table('refunds')
                ->where('payment_transaction_id', $transactionId)
                ->where('status', 'pending')
                ->exists();
        }

        $message = $refundRequested
            ? 'VNPay đã xác nhận giao dịch nhưng đơn không thể tiếp tục; yêu cầu hoàn tiền đang chờ xử lý.'
            : ($code === '00' ? 'Thanh toán VNPay đã được ghi nhận.'
                : ($code === '02' ? 'Giao dịch này đã được ghi nhận trước đó.' : 'Thanh toán chưa thành công hoặc dữ liệu xác thực không hợp lệ.'));

        return redirect()->route('my-bookings')->with($code === '00' || $code === '02' ? 'success' : 'error', $message);
    }

    public function ipn(Request $request)
    {
        $code = $this->vnpay->processCallback($request->query(), 'ipn_received', $request->ip());
        return response()->json(['RspCode' => $code, 'Message' => match ($code) {
            '00' => 'Confirm Success', '01' => 'Order not found', '02' => 'Order already confirmed',
            '04' => 'Invalid amount', '97' => 'Invalid signature', default => 'Unknown error',
        }]);
    }
}
