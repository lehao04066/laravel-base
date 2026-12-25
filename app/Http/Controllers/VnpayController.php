<?php

namespace App\Http\Controllers;

use App\Models\Booking;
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
            return redirect()->away($this->vnpay->createPaymentUrl($booking, $request->ip()));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function return(Request $request)
    {
        $input = $request->query();
        $valid = $this->vnpay->verifySignature($input);
        if (! $valid) {
            return redirect()->route('my-bookings')->with('error', 'Thông tin trả về từ VNPay không hợp lệ.');
        }

        // A valid browser return is signed by VNPay and carries the same
        // transaction fields as IPN. Apply it through the same idempotent
        // settlement path so local development does not depend on VNPay being
        // able to reach a localhost IPN endpoint.
        $settlementCode = $this->vnpay->processCallback($input, 'return_received', $request->ip());
        $success = ($input['vnp_ResponseCode'] ?? '') === '00'
            && ($input['vnp_TransactionStatus'] ?? '') === '00'
            && in_array($settlementCode, ['00', '02'], true);

        if ($success && DB::table('refunds')
            ->join('payment_transactions', 'refunds.payment_transaction_id', '=', 'payment_transactions.id')
            ->where('payment_transactions.transaction_code', $input['vnp_TxnRef'] ?? '')
            ->exists()) {
            return redirect()->route('my-bookings')->with('error', 'VNPay đã ghi nhận tiền nhưng đơn không thể xác nhận. Hệ thống đã tạo yêu cầu hoàn tiền. Vui lòng không thanh toán lại và liên hệ GoSport.');
        }

        $message = match (true) {
            $success => 'Thanh toán VNPay đã được ghi nhận và trạng thái đơn đã cập nhật.',
            ($input['vnp_ResponseCode'] ?? '') === '24' => 'Bạn đã hủy giao dịch VNPay; đơn chưa được thanh toán.',
            $settlementCode === '04' => 'Số tiền VNPay trả về không khớp với đơn đặt. Vui lòng liên hệ GoSport để đối soát.',
            $settlementCode === '01' => 'Không tìm thấy giao dịch VNPay tương ứng với đơn đặt.',
            default => 'Giao dịch VNPay chưa thanh toán thành công; trạng thái đơn chưa được xác nhận.',
        };

        return redirect()->route('my-bookings')->with($success ? 'success' : 'error', $message);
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
