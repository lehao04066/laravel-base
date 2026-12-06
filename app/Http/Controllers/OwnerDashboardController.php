<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OwnerDashboardController extends Controller
{
    private const PEAK_START_MINUTE = 18 * 60;
    private const PEAK_END_MINUTE = 21 * 60;
    private const BOOKED_STATUSES = ['confirmed', 'checked_in', 'completed'];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'venue_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $venues = Venue::where('owner_id', Auth::id())
            ->withCount(['courts' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')->get();
        $ownedVenueIds = $venues->modelKeys();
        $selectedVenueId = isset($validated['venue_id']) ? (int) $validated['venue_id'] : null;
        if ($selectedVenueId && ! in_array($selectedVenueId, $ownedVenueIds, true)) {
            abort(404);
        }
        $venueIds = $selectedVenueId ? [$selectedVenueId] : $ownedVenueIds;

        $from = Carbon::parse($validated['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? today()->toDateString())->endOfDay();
        if ($from->gt($to)) {
            return back()->withErrors(['from' => 'Ngày bắt đầu không được sau ngày kết thúc.'])->withInput();
        }

        $activeCourts = Court::whereIn('venue_id', $venueIds)->where('is_active', true)->count();
        $bookingBase = Booking::whereIn('venue_id', $venueIds)
            ->whereIn('status', self::BOOKED_STATUSES);
        $paymentBase = $this->paymentBaseQuery($venueIds);
        $refundBase = $this->refundBaseQuery($venueIds);

        $todayStart = today()->startOfDay();
        $todayEnd = today()->endOfDay();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $periodCollected = $this->sumPayments(clone $paymentBase, $from, $to);
        $periodRefunded = $this->sumRefunds(clone $refundBase, $from, $to);
        $todayCollected = $this->sumPayments(clone $paymentBase, $todayStart, $todayEnd);
        $todayRefunded = $this->sumRefunds(clone $refundBase, $todayStart, $todayEnd);
        $monthCollected = $this->sumPayments(clone $paymentBase, $monthStart, $monthEnd);
        $monthRefunded = $this->sumRefunds(clone $refundBase, $monthStart, $monthEnd);
        $allCollected = $this->sumPayments(clone $paymentBase);
        $allRefunded = $this->sumRefunds(clone $refundBase);

        $todayBookings = (clone $bookingBase)->whereDate('booking_date', today())->with('items')->get();
        $peakBookedMinutes = $this->bookedPeakMinutes($todayBookings);
        $peakCapacityMinutes = $activeCourts * (self::PEAK_END_MINUTE - self::PEAK_START_MINUTE);
        $peakOccupancy = $peakCapacityMinutes > 0
            ? round(min(100, ($peakBookedMinutes / $peakCapacityMinutes) * 100), 1)
            : 0;

        $todayCashByVenue = (clone $paymentBase)->whereBetween('pt.paid_at', [$todayStart, $todayEnd])
            ->select('b.venue_id', DB::raw('SUM(pt.amount) as total'))->groupBy('b.venue_id')->pluck('total', 'venue_id');
        $todayRefundByVenue = (clone $refundBase)->whereBetween('r.updated_at', [$todayStart, $todayEnd])
            ->select('b.venue_id', DB::raw('SUM(r.amount) as total'))->groupBy('b.venue_id')->pluck('total', 'venue_id');
        $todayCountByVenue = $todayBookings->groupBy('venue_id')->map->count();
        $revenueByVenue = $venues->whereIn('id', $venueIds)->map(fn ($venue) => [
            'id' => $venue->id,
            'name' => $venue->name,
            'bookings' => (int) ($todayCountByVenue[$venue->id] ?? 0),
            'collected' => (float) ($todayCashByVenue[$venue->id] ?? 0),
            'refunded' => (float) ($todayRefundByVenue[$venue->id] ?? 0),
            'revenue' => (float) ($todayCashByVenue[$venue->id] ?? 0) - (float) ($todayRefundByVenue[$venue->id] ?? 0),
        ])->sortByDesc('revenue')->values();

        $ledgerPayments = (clone $paymentBase)->whereBetween('pt.paid_at', [$from, $to])
            ->select([
                'pt.id', 'pt.transaction_code as reference', 'pt.gateway as method', 'pt.amount',
                'pt.paid_at as occurred_at', 'b.booking_code', 'b.venue_id', 'v.name as venue_name',
                'u.name as customer_name',
            ])->orderByDesc('pt.paid_at')->limit(200)->get()->map(fn ($row) => [
                'kind' => 'in', 'reference' => $row->reference, 'method' => $this->paymentMethodLabel($row->method),
                'amount' => (float) $row->amount, 'occurred_at' => Carbon::parse($row->occurred_at),
                'booking_code' => $row->booking_code, 'venue_id' => (int) $row->venue_id,
                'venue_name' => $row->venue_name, 'customer_name' => $row->customer_name,
                'status' => 'Đã thu',
            ]);
        $ledgerRefunds = (clone $refundBase)->whereBetween('r.updated_at', [$from, $to])
            ->select([
                'r.id', 'r.amount', 'r.updated_at as occurred_at', 'r.reason', 'b.booking_code',
                'b.venue_id', 'v.name as venue_name', 'u.name as customer_name',
            ])->orderByDesc('r.updated_at')->limit(200)->get()->map(fn ($row) => [
                'kind' => 'out', 'reference' => 'RF-'.$row->id, 'method' => 'Hoàn tiền · '.$row->reason,
                'amount' => -1 * (float) $row->amount, 'occurred_at' => Carbon::parse($row->occurred_at),
                'booking_code' => $row->booking_code, 'venue_id' => (int) $row->venue_id,
                'venue_name' => $row->venue_name, 'customer_name' => $row->customer_name,
                'status' => 'Đã hoàn',
            ]);
        $cashLedger = $ledgerPayments->concat($ledgerRefunds)->sortByDesc('occurred_at')->take(200)->values();

        $stats = [
            'venues' => count($venueIds),
            'courts' => $activeCourts,
            'today' => $todayBookings->count(),
            'peak_occupancy' => $peakOccupancy,
            'peak_window' => '18:00 - 21:00',
            'today_revenue' => $todayCollected - $todayRefunded,
            'month_revenue' => $monthCollected - $monthRefunded,
            'period_revenue' => $periodCollected - $periodRefunded,
            'all_revenue' => $allCollected - $allRefunded,
            'period_collected' => $periodCollected,
            'period_refunded' => $periodRefunded,
        ];

        $chartData = $this->chartData($venueIds, $activeCourts);
        $recentBookings = (clone $bookingBase)->with(['user', 'venue'])->latest()->take(8)->get();

        return view('owner.dashboard', compact(
            'venues', 'stats', 'recentBookings', 'revenueByVenue', 'chartData',
            'cashLedger', 'from', 'to', 'selectedVenueId'
        ));
    }

    public function showVenue(int $venueId): View
    {
        $venue = Venue::where('owner_id', Auth::id())
            ->with(['courts' => fn ($query) => $query->orderBy('court_number')])->findOrFail($venueId);
        $venueIds = [$venue->id];
        $bookings = Booking::where('venue_id', $venue->id)->whereIn('status', self::BOOKED_STATUSES);
        $recentBookings = (clone $bookings)->with('user')->latest()->take(12)->get();
        $paymentBase = $this->paymentBaseQuery($venueIds);
        $refundBase = $this->refundBaseQuery($venueIds);
        $todayStart = today()->startOfDay();
        $todayEnd = today()->endOfDay();
        $stats = [
            'bookings' => (clone $bookings)->count(),
            'today' => (clone $bookings)->whereDate('booking_date', today())->count(),
            'revenue' => $this->sumPayments(clone $paymentBase) - $this->sumRefunds(clone $refundBase),
            'today_revenue' => $this->sumPayments(clone $paymentBase, $todayStart, $todayEnd)
                - $this->sumRefunds(clone $refundBase, $todayStart, $todayEnd),
            'active_courts' => $venue->courts->where('is_active', true)->count(),
        ];
        $chartData = $this->chartData($venueIds, $stats['active_courts']);

        return view('owner.venue', compact('venue', 'stats', 'recentBookings', 'chartData'));
    }

    private function paymentBaseQuery(array $venueIds): Builder
    {
        return DB::table('payment_transactions as pt')
            ->join('bookings as b', 'b.id', '=', 'pt.booking_id')
            ->join('venues as v', 'v.id', '=', 'b.venue_id')
            ->leftJoin('users as u', 'u.id', '=', 'b.user_id')
            ->whereIn('b.venue_id', $venueIds)
            ->whereNull('b.deleted_at')
            ->where('pt.status', 'succeeded')
            ->whereNotNull('pt.paid_at')
            ->where('pt.amount', '>', 0);
    }

    private function refundBaseQuery(array $venueIds): Builder
    {
        return DB::table('refunds as r')
            ->join('bookings as b', 'b.id', '=', 'r.booking_id')
            ->join('venues as v', 'v.id', '=', 'b.venue_id')
            ->leftJoin('users as u', 'u.id', '=', 'b.user_id')
            ->whereIn('b.venue_id', $venueIds)
            ->whereNull('b.deleted_at')
            ->where('r.status', 'processed')
            ->where('r.amount', '>', 0);
    }

    private function sumPayments(Builder $query, ?Carbon $from = null, ?Carbon $to = null): float
    {
        if ($from && $to) $query->whereBetween('pt.paid_at', [$from, $to]);

        return (float) $query->sum('pt.amount');
    }

    private function sumRefunds(Builder $query, ?Carbon $from = null, ?Carbon $to = null): float
    {
        if ($from && $to) $query->whereBetween('r.updated_at', [$from, $to]);

        return (float) $query->sum('r.amount');
    }

    private function bookedPeakMinutes($bookings): int
    {
        $minutes = 0;
        foreach ($bookings as $booking) {
            foreach ($booking->items as $item) {
                $start = $this->timeToMinutes($item->start_time);
                $end = $this->timeToMinutes($item->end_time);
                if ($end < $start) $end += 24 * 60;
                $minutes += max(0, min($end, self::PEAK_END_MINUTE) - max($start, self::PEAK_START_MINUTE));
            }
        }

        return $minutes;
    }

    private function timeToMinutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return ($hour * 60) + $minute;
    }

    private function chartData(array $venueIds, int $activeCourtCount): array
    {
        $dates = collect(range(6, 0))->map(fn (int $daysAgo) => today()->subDays($daysAgo));
        $from = $dates->first()->copy()->startOfDay();
        $to = $dates->last()->copy()->endOfDay();
        $paymentBase = $this->paymentBaseQuery($venueIds);
        $refundBase = $this->refundBaseQuery($venueIds);
        $payments = (clone $paymentBase)->whereBetween('pt.paid_at', [$from, $to])
            ->selectRaw('DATE(pt.paid_at) as day, SUM(pt.amount) as total')->groupBy('day')->pluck('total', 'day');
        $refunds = (clone $refundBase)->whereBetween('r.updated_at', [$from, $to])
            ->selectRaw('DATE(r.updated_at) as day, SUM(r.amount) as total')->groupBy('day')->pluck('total', 'day');
        $bookings = Booking::whereIn('venue_id', $venueIds)->whereIn('status', self::BOOKED_STATUSES)
            ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])->with('items')->get()
            ->groupBy(fn ($booking) => $booking->booking_date->toDateString());
        $capacity = $activeCourtCount * (self::PEAK_END_MINUTE - self::PEAK_START_MINUTE);

        return $dates->map(function (Carbon $date) use ($payments, $refunds, $bookings, $capacity) {
            $key = $date->toDateString();
            $dayBookings = $bookings->get($key, collect());
            $bookedMinutes = $this->bookedPeakMinutes($dayBookings);

            return [
                'label' => $date->format('d/m'),
                'bookings' => $dayBookings->count(),
                'revenue' => (float) ($payments[$key] ?? 0) - (float) ($refunds[$key] ?? 0),
                'occupancy' => $capacity > 0 ? round(min(100, ($bookedMinutes / $capacity) * 100), 1) : 0,
            ];
        })->values()->all();
    }

    private function paymentMethodLabel(string $gateway): string
    {
        return [
            'vnpay' => 'VNPay', 'vietqr' => 'VietQR', 'wallet' => 'Ví GoSport',
            'cash' => 'Tiền mặt', 'card' => 'Thẻ',
        ][$gateway] ?? strtoupper($gateway);
    }
}
