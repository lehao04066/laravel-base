<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\GatewayPaymentInitiator;
use App\Services\ZaloPayService;
use Illuminate\Http\Request;
use Throwable;

class ZaloPayController extends Controller
{
    public function create(string|int $id, Request $request, GatewayPaymentInitiator $initiator, ZaloPayService $zaloPay)
    {
        $booking = Booking::query()->where(is_numeric($id) ? 'id' : 'booking_code', $id)
            ->where('user_id', $request->user()->id)->firstOrFail();
        try {
            $payment = $initiator->begin($booking, 'zalopay', $request->ip());

            return redirect()->away($zaloPay->createPaymentUrl($payment, (string) $request->ip()));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', $exception->getMessage());
        }
    }

    public function callback(Request $request, ZaloPayService $zaloPay)
    {
        try {
            $accepted = $zaloPay->processCallback($request->all(), $request->ip());
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['return_code' => 0, 'return_message' => 'Callback processing error']);
        }

        return response()->json([
            'return_code' => $accepted ? 1 : -1,
            'return_message' => $accepted ? 'success' : 'invalid callback',
        ], $accepted ? 200 : 400);
    }

    public function return()
    {
        return redirect()->route('my-bookings')->with('success', 'Đã quay về từ ZaloPay. Trạng thái đơn chỉ cập nhật sau khi nhận callback server-to-server.');
    }
}
