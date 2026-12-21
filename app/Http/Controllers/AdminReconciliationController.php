<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReconciliationController extends Controller
{
    private const ONLINE_GATEWAYS = ['vnpay', 'vietqr', 'momo', 'zalopay'];

    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = Carbon::parse($data['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($data['to'] ?? today()->toDateString())->endOfDay();
        if ($from->gt($to)) {
            return back()->withErrors(['to' => 'Ngày kết thúc không được trước ngày bắt đầu.'])->withInput();
        }

        $payments = DB::table('payment_transactions as payments')
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->join('venues', 'venues.id', '=', 'bookings.venue_id')
            ->whereNull('bookings.deleted_at')
            ->whereIn('payments.gateway', self::ONLINE_GATEWAYS)
            ->where('payments.status', 'succeeded')
            ->whereNotNull('payments.paid_at')
            ->whereBetween('payments.paid_at', [$from, $to])
            ->select('venues.id as venue_id', 'venues.name as venue_name', 'payments.gateway')
            ->selectRaw('COUNT(payments.id) as payment_count, SUM(payments.amount) as received_amount')
            ->groupBy('venues.id', 'venues.name', 'payments.gateway')
            ->get();
        $refunds = DB::table('refunds')
            ->join('bookings', 'bookings.id', '=', 'refunds.booking_id')
            ->join('payment_transactions as payments', 'payments.id', '=', 'refunds.payment_transaction_id')
            ->whereNull('bookings.deleted_at')
            ->whereIn('payments.gateway', self::ONLINE_GATEWAYS)
            ->where('refunds.status', 'processed')
            ->whereBetween('refunds.updated_at', [$from, $to])
            ->select('bookings.venue_id')
            ->selectRaw('SUM(refunds.amount) as refunded_amount')
            ->groupBy('bookings.venue_id')
            ->pluck('refunded_amount', 'venue_id');

        $rows = Venue::query()->orderBy('name')->get(['id', 'name'])->map(function (Venue $venue) use ($payments, $refunds): array {
            $venuePayments = $payments->where('venue_id', $venue->id);
            $vnpay = (float) $venuePayments->where('gateway', 'vnpay')->sum('received_amount');
            $vietqr = (float) $venuePayments->where('gateway', 'vietqr')->sum('received_amount');
            $momo = (float) $venuePayments->where('gateway', 'momo')->sum('received_amount');
            $zalopay = (float) $venuePayments->where('gateway', 'zalopay')->sum('received_amount');
            $refunded = (float) ($refunds[$venue->id] ?? 0);

            return [
                'venue' => $venue->name,
                'vnpay' => $vnpay,
                'vietqr' => $vietqr,
                'momo' => $momo,
                'zalopay' => $zalopay,
                'payment_count' => (int) $venuePayments->sum('payment_count'),
                'refunded' => $refunded,
                'net' => $vnpay + $vietqr + $momo + $zalopay - $refunded,
            ];
        });

        return view('admin.reconciliation', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'totals' => [
                'vnpay' => (float) $rows->sum('vnpay'),
                'vietqr' => (float) $rows->sum('vietqr'),
                'momo' => (float) $rows->sum('momo'),
                'zalopay' => (float) $rows->sum('zalopay'),
                'payment_count' => (int) $rows->sum('payment_count'),
                'refunded' => (float) $rows->sum('refunded'),
                'net' => (float) $rows->sum('net'),
            ],
        ]);
    }
}
