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

        // VNPay may not be able to reach a local development IPN URL. The signed
        // browser return is still authenticated, so settle it through the same
        // idempotent callback handler; IPN remains the source for unattended returns.
        $code = $this->vnpay->processCallback($input, 'return_received', $request->ip());
        $message = match (true) {
            $code === '00' && ($input['vnp_ResponseCode'] ?? '') === '00' => 'Thanh toán VNPay thành công. Đơn đặt sân đã được cập nhật.',
            $code === '02' && ($input['vnp_ResponseCode'] ?? '') === '00' => 'Khoản thanh toán này đã được ghi nhận trước đó. Trạng thái đơn đã được cập nhật.',
            ($input['vnp_ResponseCode'] ?? '') === '24' => 'Bạn đã hủy giao dịch VNPay. Đơn vẫn chờ thanh toán; bạn có thể thử lại khi thời gian giữ sân còn hiệu lực.',
            $code === '01' => 'Không tìm thấy giao dịch VNPay tương ứng với đơn này.',
            $code === '04' => 'Số tiền VNPay trả về không khớp với giao dịch. Đơn chưa được cập nhật.',
            default => 'Giao dịch VNPay chưa thành công. Vui lòng kiểm tra trạng thái đơn trước khi thử lại.',
        };

        $success = in_array($code, ['00', '02'], true) && ($input['vnp_ResponseCode'] ?? '') === '00';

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
