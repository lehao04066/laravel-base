<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\VnpayService;
use Illuminate\Http\Request;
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
        if (! $valid) {
            return redirect()->route('my-bookings')->with('error', 'Thông tin trả về từ VNPay không hợp lệ.');
        }

        $message = match ($input['vnp_ResponseCode'] ?? '') {
            '00' => 'Đã quay về từ VNPay. Trạng thái đơn được cập nhật khi hệ thống nhận xác nhận từ cổng thanh toán.',
            '24' => 'Bạn đã hủy giao dịch VNPay.',
            default => 'Giao dịch VNPay chưa thành công.',
        };

        return redirect()->route('my-bookings')->with(($input['vnp_ResponseCode'] ?? '') === '00' ? 'success' : 'error', $message);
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
