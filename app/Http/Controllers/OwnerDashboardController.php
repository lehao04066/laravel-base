<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Venue;
use App\Models\VenueCancellationPolicy;
use App\Models\VenueFinancialStatement;
use App\Models\VenueWithdrawal;
use App\Services\PlatformPaymentSettings;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $venues = Venue::whereIn('id', Auth::user()->managedVenueIds())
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
                DB::raw('COALESCE(b.customer_name, u.name) as customer_name'),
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
                'b.venue_id', 'v.name as venue_name', DB::raw('COALESCE(b.customer_name, u.name) as customer_name'),
            ])->orderByDesc('r.updated_at')->limit(200)->get()->map(fn ($row) => [
                'kind' => 'out', 'reference' => 'RF-'.$row->id, 'method' => 'Hoàn tiền · '.$row->reason,
                'amount' => -1 * (float) $row->amount, 'occurred_at' => Carbon::parse($row->occurred_at),
                'booking_code' => $row->booking_code, 'venue_id' => (int) $row->venue_id,
                'venue_name' => $row->venue_name, 'customer_name' => $row->customer_name,
                'status' => 'Đã hoàn',
            ]);
        $ledgerWithdrawals = VenueWithdrawal::with('venue:id,name')
            ->whereIn('venue_id', $venueIds)->where('status', 'completed')
            ->whereBetween('completed_at', [$from, $to])->latest('completed_at')->limit(200)->get()
            ->map(fn ($row) => [
                'kind' => 'out', 'reference' => $row->order_code, 'method' => 'Chi doanh thu',
                'amount' => -1 * (float) $row->amount, 'occurred_at' => $row->completed_at,
                'booking_code' => '—', 'venue_id' => (int) $row->venue_id,
                'venue_name' => $row->venue?->name ?? 'Cụm sân', 'customer_name' => 'Chủ sân',
                'status' => 'Đã chuyển',
            ]);
        $cashLedger = $ledgerPayments->concat($ledgerRefunds)->concat($ledgerWithdrawals)
            ->sortByDesc('occurred_at')->take(200)->values();
        $statements = VenueFinancialStatement::with(['venue:id,name', 'withdrawal'])
            ->whereIn('venue_id', $venueIds)->latest('period_end')->take(30)->get();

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
            'cashLedger', 'statements', 'from', 'to', 'selectedVenueId'
        ));
    }

    public function showVenue(int $venueId): View
    {
        $venue = Venue::whereIn('id', Auth::user()->managedVenueIds())
            ->with([
                'courts' => fn ($query) => $query->orderBy('court_number'),
                'cancellationPolicies',
            ])->findOrFail($venueId);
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

    public function cancellationPolicies(): View
    {
        $venues = Venue::whereIn('id', Auth::user()->managedVenueIds())
            ->with('cancellationPolicies')
            ->orderBy('name')
            ->get();

        return view('owner.cancellation-policies', compact('venues'));
    }

    public function updateCancellationPolicies(Request $request, int $venueId)
    {
        $venue = Venue::whereIn('id', Auth::user()->managedVenueIds())->findOrFail($venueId);
        $rawPolicies = collect($request->input('policies', []))
            ->filter(function ($policy): bool {
                return is_array($policy)
                    && (($policy['min_hours_before_start'] ?? '') !== ''
                        || ($policy['refund_percentage'] ?? '') !== '');
            })->values()->all();
        $request->merge(['policies' => $rawPolicies]);

        $validated = $request->validate([
            'policies' => ['required', 'array', 'min:1', 'max:20'],
            'policies.*.min_hours_before_start' => ['required', 'integer', 'min:0', 'max:8760'],
            'policies.*.refund_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'policies.max' => 'Chỉ được tạo tối đa 20 mốc hoàn tiền.',
            'policies.required' => 'Vui lòng nhập ít nhất một mốc hoàn tiền.',
            'policies.min' => 'Vui lòng nhập ít nhất một mốc hoàn tiền.',
            'policies.*.min_hours_before_start.required' => 'Vui lòng nhập số giờ của mốc hoàn tiền.',
            'policies.*.min_hours_before_start.integer' => 'Số giờ phải là số nguyên.',
            'policies.*.min_hours_before_start.min' => 'Số giờ không được nhỏ hơn 0.',
            'policies.*.refund_percentage.required' => 'Vui lòng nhập tỷ lệ hoàn tiền.',
            'policies.*.refund_percentage.numeric' => 'Tỷ lệ hoàn tiền phải là số.',
            'policies.*.refund_percentage.min' => 'Tỷ lệ hoàn tiền không được nhỏ hơn 0%.',
            'policies.*.refund_percentage.max' => 'Tỷ lệ hoàn tiền không được lớn hơn 100%.',
        ]);

        $policies = collect($validated['policies'] ?? [])
            ->map(fn (array $policy): array => [
                'min_hours_before_start' => (int) $policy['min_hours_before_start'],
                'refund_percentage' => min(100, max(0, (float) $policy['refund_percentage'])),
            ])->sortByDesc('min_hours_before_start')->values();
        if ($policies->pluck('min_hours_before_start')->duplicates()->isNotEmpty()) {
            return back()->withErrors(['policies' => 'Mỗi số giờ chỉ được dùng một lần.'])->withInput();
        }

        DB::transaction(function () use ($venue, $policies): void {
            $venue->cancellationPolicies()->delete();
            foreach ($policies as $policy) {
                VenueCancellationPolicy::create([
                    'venue_id' => $venue->id,
                    ...$policy,
                ]);
            }

            // The old pair of columns is kept only as a fallback for venues
            // that have not configured the new multi-rule policy yet.
            $venue->update([
                'cancellation_cutoff_hours' => null,
                'cancellation_refund_percentage' => null,
            ]);
        });

        return back()->with('success', 'Đã lưu chính sách hủy và hoàn tiền tự động cho cụm sân.');
    }

    public function createStatement(Request $request)
    {
        $data = $request->validate([
            'venue_id' => ['required', 'integer'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);
        $start = Carbon::parse($data['period_start'])->startOfDay();
        $end = Carbon::parse($data['period_end'])->endOfDay();

        $statement = DB::transaction(function () use ($data, $start, $end) {
            $venue = Venue::whereIn('id', Auth::user()->managedVenueIds())->whereKey($data['venue_id'])
                ->lockForUpdate()->firstOrFail();
            $existing = VenueFinancialStatement::where('venue_id', $venue->id)
                ->whereDate('period_start', $start)->whereDate('period_end', $end)->first();
            if ($existing) return ['statement' => $existing, 'created' => false, 'overlap' => false];
            $overlapExists = VenueFinancialStatement::where('venue_id', $venue->id)
                ->whereDate('period_start', '<=', $end->toDateString())
                ->whereDate('period_end', '>=', $start->toDateString())
                ->exists();
            if ($overlapExists) return ['statement' => null, 'created' => false, 'overlap' => true];

            $payments = DB::table('payment_transactions as pt')
                ->join('bookings as b', 'b.id', '=', 'pt.booking_id')
                ->where('b.venue_id', $venue->id)->whereNull('b.deleted_at')
                ->where('pt.status', 'succeeded')->whereNotNull('pt.paid_at')
                ->where('pt.amount', '>', 0)->whereBetween('pt.paid_at', [$start, $end]);
            $refunds = DB::table('refunds as r')
                ->join('bookings as b', 'b.id', '=', 'r.booking_id')
                ->where('b.venue_id', $venue->id)->whereNull('b.deleted_at')
                ->where('r.status', 'processed')->where('r.amount', '>', 0)
                ->whereBetween('r.updated_at', [$start, $end]);

            $gross = (float) (clone $payments)->sum('pt.amount');
            $refundTotal = (float) (clone $refunds)->sum('r.amount');
            $platformFeeGross = (float) (clone $payments)->sum(DB::raw("CASE
                WHEN pt.platform_fee_rate IS NULL AND pt.gateway IN ('vnpay', 'momo', 'zalopay', 'vietqr')
                    THEN ROUND(pt.amount * ".PlatformPaymentSettings::feeRate()." / 100, 0)
                ELSE COALESCE(pt.platform_fee_amount, 0)
            END"));
            $linkedRefundFee = (float) DB::table('refunds as r')
                ->join('payment_transactions as pt', 'pt.id', '=', 'r.payment_transaction_id')
                ->join('bookings as b', 'b.id', '=', 'r.booking_id')
                ->where('b.venue_id', $venue->id)->whereNull('b.deleted_at')
                ->where('r.status', 'processed')->whereBetween('r.updated_at', [$start, $end])
                ->sum(DB::raw("CASE WHEN pt.gateway IN ('vnpay', 'momo', 'zalopay', 'vietqr') THEN ROUND(r.amount * COALESCE(pt.platform_fee_rate, ".PlatformPaymentSettings::feeRate().") / 100, 0) ELSE 0 END"));
            $feeRate = $gross > 0 ? round($platformFeeGross / $gross * 100, 2) : PlatformPaymentSettings::feeRate();
            $platformFee = max(0, $platformFeeGross - $linkedRefundFee);
            $ownerNet = $gross - $refundTotal - $platformFee;

            $created = VenueFinancialStatement::create([
                'venue_id' => $venue->id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'gross_collected' => $gross,
                'refunds_processed' => $refundTotal,
                'fee_rate' => $feeRate,
                'platform_fee' => $platformFee,
                'owner_net' => $ownerNet,
                'payment_count' => (clone $payments)->count('pt.id'),
                'refund_count' => (clone $refunds)->count('r.id'),
                'status' => 'reconciled',
                'created_by_user_id' => Auth::id(),
            ]);

            return ['statement' => $created, 'created' => true, 'overlap' => false];
        });

        if ($statement['overlap']) {
            return back()->with('error', 'Khoảng ngày này chồng lấn với bảng kê đã tạo cho cụm sân. Không tạo bảng kê để tránh tính trùng doanh thu.');
        }

        $configuredFeeRate = PlatformPaymentSettings::feeRate();

        return redirect()->route('owner.dashboard')->with(
            'success', $statement['created']
                ? 'Đã tạo bảng kê đối soát. Phí vận hành nền tảng '.rtrim(rtrim(number_format($configuredFeeRate, 2, '.', ''), '0'), '.').'% đã được khấu trừ.'
                : 'Bảng kê cho cụm sân và kỳ này đã tồn tại; hệ thống không tạo trùng.'
        );
    }

    public function createWithdrawal(Request $request, VenueFinancialStatement $statement)
    {
        $data = $request->validate([
            'bank_code' => ['required', 'string', 'max:20'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{6,34}$/'],
            'account_name' => ['required', 'string', 'max:120'],
        ]);

        $result = DB::transaction(function () use ($statement, $data) {
            $locked = VenueFinancialStatement::whereKey($statement->id)
                ->whereHas('venue', fn ($query) => $query->whereIn('venues.id', Auth::user()->managedVenueIds()))
                ->lockForUpdate()->firstOrFail();
            $existing = VenueWithdrawal::where('venue_financial_statement_id', $locked->id)->first();
            if ($existing) return ['created' => false, 'withdrawal' => $existing];
            if ((float) $locked->owner_net <= 0) {
                return ['created' => false, 'error' => 'Bảng kê không có số dư được phép rút.'];
            }

            $withdrawal = VenueWithdrawal::create([
                'order_code' => 'WD'.now()->format('ymd').Str::upper(Str::random(12)),
                'venue_financial_statement_id' => $locked->id,
                'venue_id' => $locked->venue_id,
                'owner_id' => Auth::id(),
                'amount' => $locked->owner_net,
                'provider' => 'vietqr_pro',
                'bank_code' => strtoupper($data['bank_code']),
                'account_number' => $data['account_number'],
                'account_name' => trim($data['account_name']),
                'status' => 'queued',
            ]);

            return ['created' => true, 'withdrawal' => $withdrawal];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }
        if (! $result['created']) {
            return back()->with('error', 'Bảng kê này đã có lệnh rút '.$result['withdrawal']->order_code.'. Hệ thống không tạo lệnh trùng.');
        }

        return redirect()->route('owner.dashboard')->with(
            'success', 'Đã tạo lệnh '.$result['withdrawal']->order_code.' ở trạng thái chờ xử lý. Chưa có lệnh chuyển tiền nào được gửi tới ngân hàng.'
        );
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
