<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\GatewayPaymentInitiator;
use App\Services\MomoService;
use Illuminate\Http\Request;
use Throwable;

class MomoController extends Controller
{
    public function create(string|int $id, Request $request, GatewayPaymentInitiator $initiator, MomoService $momo)
    {
        $booking = Booking::query()->where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', $request->user()->id)->firstOrFail();
        try {
            $payment = $initiator->begin($booking, 'momo', $request->ip());

            return redirect()->away($momo->createPaymentUrl($payment));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', $exception->getMessage());
        }
    }

    public function ipn(Request $request, MomoService $momo)
    {
        try {
            $accepted = $momo->processIpn($request->all(), $request->ip());
        } catch (Throwable $exception) {
            report($exception);
            $accepted = false;
        }

        return response()->json($momo->ipnAcknowledgement($accepted), $accepted ? 200 : 400);
    }

    public function return(Request $request, MomoService $momo)
    {
        if (! $momo->verifyReturn($request->query())) {
            return redirect()->route('my-bookings')->with('error', 'Không xác minh được kết quả quay về từ MoMo; trạng thái đơn chỉ cập nhật sau IPN.');
        }

        return redirect()->route('my-bookings')->with(
            (int) $request->query('resultCode', -1) === 0 ? 'success' : 'error',
            (int) $request->query('resultCode', -1) === 0
                ? 'MoMo đã nhận kết quả thanh toán. Hệ thống đang đối chiếu IPN để cập nhật đơn.'
                : 'Giao dịch MoMo chưa thành công hoặc đã bị hủy.'
        );
    }
}
