<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Invoice;
use App\Models\OperatingHour;
use App\Models\PaymentTransaction;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Models\Venue;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Models\WalletAccount;
use App\Support\CourtTime;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public const CUSTOMER_REFUND_CUTOFF_HOURS = 24;

    public const CUSTOMER_REFUND_PERCENTAGE = 100;

    protected CourtAvailabilityService $availabilityService;

    protected PricingService $pricingService;

    protected VoucherService $voucherService;

    protected InvoiceService $invoiceService;

    protected BookingNotifier $notifier;

    public function __construct(
        CourtAvailabilityService $availabilityService,
        PricingService $pricingService,
        VoucherService $voucherService,
        InvoiceService $invoiceService,
        BookingNotifier $notifier
    ) {
        $this->availabilityService = $availabilityService;
        $this->pricingService = $pricingService;
        $this->voucherService = $voucherService;
        $this->invoiceService = $invoiceService;
        $this->notifier = $notifier;
    }

    /**
     * Create a booking with atomic database transactions and concurrency locking.
     */
    public function createBooking(
        User $user,
        Venue $venue,
        string $date,
        array $slots, // [['court_id' => 1, 'start_time' => '18:00:00', 'end_time' => '19:00:00'], ...]
        ?string $notes = null,
        ?string $voucherCode = null,
        string $paymentMethod = 'cash',
        string $paymentMode = 'full',
        ?array $walkInCustomer = null,
        ?int $parentBookingId = null,
        bool $allowStartAtNow = false,
        ?array $serviceItems = null,
        float $automaticDiscountPercentage = 0
    ): Booking {
        if (empty($slots)) {
            throw new Exception('Vui lòng chọn ít nhất một khung giờ đặt sân.');
        }

        // Normalize and validate the complete selection before opening the
        // transaction. This keeps the browser UI and direct HTTP requests
        // subject to the same child-court, schedule and duration rules.
        $slots = $this->normalizeAndValidateSlots($venue, $date, $slots, $allowStartAtNow);

        // Sort slot court IDs to prevent database deadlocks on concurrent bookings
        usort($slots, function ($a, $b) {
            if ($a['court_id'] === $b['court_id']) {
                return strcmp($a['start_time'], $b['start_time']);
            }

            return $a['court_id'] <=> $b['court_id'];
        });

        if (! in_array($paymentMethod, ['wallet', 'vnpay', 'cash', 'pay_at_venue'], true)) {
            throw new Exception('Phương thức thanh toán không hợp lệ.');
        }
        if (in_array($paymentMethod, PlatformPaymentSettings::ONLINE_GATEWAYS, true)
            && ! PlatformPaymentSettings::gatewayEnabled($paymentMethod)) {
            throw new Exception('Cổng thanh toán này hiện đang tạm ngưng. Vui lòng chọn phương thức khác.');
        }
        if (! in_array($paymentMode, ['deposit', 'full'], true)) {
            throw new Exception('Hình thức thanh toán không hợp lệ.');
        }
        if ($paymentMode === 'deposit' && in_array($paymentMethod, ['cash', 'pay_at_venue'], true)) {
            throw new Exception('Đặt cọc cần thanh toán bằng Ví GoSport hoặc VNPay.');
        }
        if ($walkInCustomer !== null && ($paymentMethod !== 'cash' || $paymentMode !== 'full')) {
            throw new Exception('Đơn đặt tại quầy cần được ghi nhận thanh toán tiền mặt toàn bộ.');
        }
        if ($walkInCustomer !== null && (trim((string) ($walkInCustomer['name'] ?? '')) === '' || trim((string) ($walkInCustomer['phone'] ?? '')) === '')) {
            throw new Exception('Vui lòng nhập tên và số điện thoại khách hàng.');
        }

        return DB::transaction(function () use ($user, $venue, $date, $slots, $notes, $voucherCode, $paymentMethod, $paymentMode, $walkInCustomer, $parentBookingId, $allowStartAtNow, $serviceItems, $automaticDiscountPercentage) {
            $courtIds = array_unique(array_column($slots, 'court_id'));
            $courts = Court::whereIn('id', $courtIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($courts->count() !== count($courtIds)) {
                throw new Exception('Sân đã chọn không còn tồn tại.');
            }

            $totalAmount = 0.00;
            $itemsData = [];

            foreach ($slots as $slot) {
                $courtId = (int) $slot['court_id'];
                $startTime = strlen($slot['start_time']) === 5 ? $slot['start_time'].':00' : $slot['start_time'];
                $endTime = strlen($slot['end_time']) === 5 ? $slot['end_time'].':00' : $slot['end_time'];

                $court = $courts->get($courtId);

                // 2. Strict backend availability check
                if (! $this->availabilityService->isSlotAvailable($courtId, $date, $startTime, $endTime, null, $allowStartAtNow)) {
                    throw new \App\Exceptions\SlotUnavailable("Sân {$court->name} vào khung giờ {$startTime} - {$endTime} không khả dụng hoặc vừa có người đặt.");
                }

                // 3. Calculate price per slot on the server
                $pricing = $this->pricingService->calculateSlotPrice($court, $date, $startTime, $endTime);
                $totalAmount += $pricing['amount'];

                $itemsData[] = [
                    'court_id' => $courtId,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'duration_minutes' => $pricing['duration_minutes'],
                    'hourly_rate' => $pricing['hourly_rate'],
                    'amount' => $pricing['amount'],
                ];
            }

            $bookingServices = $this->prepareBookingServices($venue, $serviceItems ?? []);
            $totalAmount += collect($bookingServices)->sum('total_price');

            // 4. Validate voucher on the server after calculating the real order total
            $discountAmount = 0.00;
            $voucher = null;
            if ($voucherCode) {
                $voucherResult = $this->voucherService->applyVoucher($voucherCode, $totalAmount, $user->id, $venue->id);
                if (! $voucherResult['valid']) {
                    throw new Exception($voucherResult['message']);
                }

                $discountAmount = $voucherResult['discount'];
                $voucher = $voucherResult['voucher'];
            }

            // Recurring bookings receive a server-calculated discount. It is
            // applied after any voucher and cannot be set by the customer.
            $automaticDiscountPercentage = min(100, max(0, $automaticDiscountPercentage));
            if ($automaticDiscountPercentage > 0) {
                $discountAmount += round(max(0, $totalAmount - $discountAmount) * $automaticDiscountPercentage / 100);
            }

            // 5. Generate unique booking code & check-in token
            $bookingCode = 'GS-'.date('Ymd').'-'.strtoupper(Str::random(6));
            $checkInToken = 'GSCK-'.Str::uuid()->toString();

            $finalAmount = max(0.00, $totalAmount - $discountAmount);
            $depositPercentage = min(100, max(1, (float) config('booking.deposit_percentage', 30)));
            $depositAmount = $finalAmount > 0 ? min($finalAmount, round($finalAmount * $depositPercentage / 100)) : 0;
            $amountDueNow = $paymentMode === 'deposit' ? $depositAmount : $finalAmount;
            $wallet = null;
            if ($paymentMethod === 'wallet' && $amountDueNow > 0) {
                $wallet = WalletAccount::where('user_id', $user->id)->lockForUpdate()->first();
                if (! $wallet || $wallet->status !== 'active') {
                    throw new Exception('Ví GoSport chưa sẵn sàng để thanh toán.');
                }
                if ((float) $wallet->balance - (float) $wallet->frozen_balance < $amountDueNow) {
                    throw new Exception('Số dư khả dụng trong Ví GoSport không đủ để thanh toán khoản đến hạn.');
                }
            }
            $isFullyPaidAtCreation = $amountDueNow >= $finalAmount;
            $isPaidImmediately = ($paymentMethod === 'wallet' || $finalAmount <= 0) && $isFullyPaidAtCreation;
            $isPartiallyPaidImmediately = $paymentMethod === 'wallet' && $finalAmount > 0 && ! $isFullyPaidAtCreation;

            // Create the booking and payment records atomically with the slot reservation.
            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => $walkInCustomer === null ? $user->id : null,
                'customer_name' => $walkInCustomer['name'] ?? null,
                'customer_phone' => $walkInCustomer['phone'] ?? null,
                'created_by_staff_id' => $walkInCustomer === null ? null : $user->id,
                'parent_booking_id' => $parentBookingId,
                'venue_id' => $venue->id,
                'booking_date' => $date,
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'final_amount' => $finalAmount,
                'deposit_percentage' => $depositPercentage,
                'deposit_amount' => $depositAmount,
                'status' => $paymentMethod === 'vnpay' && $amountDueNow > 0 ? 'pending_payment' : 'confirmed',
                'payment_status' => $isPaidImmediately ? 'paid' : ($isPartiallyPaidImmediately ? 'partially_paid' : 'unpaid'),
                'payment_method' => $paymentMethod,
                'check_in_token' => $checkInToken,
                'notes' => $notes,
            ]);

            $payment = PaymentTransaction::create([
                'transaction_code' => 'GS'.$booking->id.'-'.Str::upper(Str::random(12)),
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'gateway' => $paymentMethod === 'pay_at_venue' ? 'cash' : $paymentMethod,
                'payment_phase' => $paymentMode === 'deposit' && ! $isFullyPaidAtCreation ? 'deposit' : 'full',
                'amount' => $amountDueNow,
                ...PlatformPaymentSettings::feeSnapshot($paymentMethod === 'pay_at_venue' ? 'cash' : $paymentMethod, $amountDueNow),
                'currency' => 'VND',
                'status' => $paymentMethod === 'wallet' || $finalAmount <= 0 ? 'succeeded' : 'pending',
                'paid_at' => $paymentMethod === 'wallet' || $finalAmount <= 0 ? now() : null,
            ]);

            if ($paymentMethod === 'wallet' && $amountDueNow > 0 && $wallet) {
                $balanceAfter = (float) $wallet->balance - $amountDueNow;
                $wallet->update(['balance' => $balanceAfter]);
                $wallet->ledgerEntries()->create([
                    'type' => 'booking_payment',
                    'amount' => $amountDueNow,
                    'balance_after' => $balanceAfter,
                    'description' => 'Thanh toán đặt sân '.$booking->booking_code,
                    'reference_id' => $payment->transaction_code,
                ]);
            }

            // 6. Record voucher use only after the booking is created successfully
            if ($voucher && $discountAmount > 0) {
                VoucherRedemption::create([
                    'voucher_id' => $voucher->id,
                    'user_id' => $user->id,
                    'booking_id' => $booking->id,
                    'discount_applied' => $discountAmount,
                    'redeemed_at' => now(),
                ]);

                $voucher->increment('used_count');
            }

            // 7. Create booking items
            foreach ($itemsData as $item) {
                $booking->items()->create($item);
            }

            // 8. Reserve selected service inventory and keep a price snapshot
            // on the booking so later product price changes do not alter it.
            $this->reserveServices($booking, $bookingServices, $user);

            // 9. Record initial status history
            $booking->statusHistories()->create([
                'old_status' => null,
                'new_status' => $booking->status,
                'changed_by_user_id' => $user->id,
                'reason' => $paymentMode === 'deposit'
                    ? ($paymentMethod === 'wallet' ? 'Đặt sân và thanh toán cọc bằng Ví GoSport' : 'Đặt sân, chờ thanh toán cọc qua '.$this->gatewayLabel($paymentMethod))
                    : ($walkInCustomer !== null ? 'Nhân viên tạo đơn trực tiếp tại quầy'
                        : ($paymentMethod === 'wallet' ? 'Đặt sân và thanh toán đủ bằng Ví GoSport' : ($paymentMethod === 'vnpay' ? 'Đặt sân, chờ thanh toán đủ qua '.$this->gatewayLabel($paymentMethod) : 'Đặt sân, thanh toán tiền mặt tại sân'))),
            ]);

            if ($booking->payment_status === 'paid') {
                $this->invoiceService->issueForBooking($booking, $payment);
            }

            if ($booking->status === 'confirmed') {
                $this->notifier->confirmed($booking);
            }

            return $booking;
        });
    }

    private function gatewayLabel(string $gateway): string
    {
        return match ($gateway) {
            default => 'VNPay',
        };
    }

    private function reserveServices(Booking $booking, array $bookingServices, User $user, ?string $requestId = null): void
    {
        foreach ($bookingServices as $service) {
            /** @var Product $product */
            $product = $service['product'];
            $product->decrement('stock_quantity', $service['quantity']);
            $booking->services()->create([
                'desk_request_id' => $requestId,
                'added_by_user_id' => $user->id,
                'product_id' => $product->id,
                'product_name' => $service['product_name'],
                'quantity' => $service['quantity'],
                'unit_price' => $service['unit_price'],
                'total_price' => $service['total_price'],
            ]);
            $product->movements()->create([
                'type' => 'out_booking',
                'quantity' => -$service['quantity'],
                'reference_id' => $booking->booking_code,
                'note' => 'Dịch vụ kèm đơn đặt sân',
                'created_by_user_id' => $user->id,
            ]);
        }
    }

    public function addDeskService(Booking $booking, User $staff, int $productId, int $quantity, string $requestId): void
    {
        DB::transaction(function () use ($booking, $staff, $productId, $quantity, $requestId) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->services()->where('desk_request_id', $requestId)->exists()) {
                return;
            }
            if ($booking->status !== 'checked_in' || $booking->parent_booking_id) {
                throw new Exception('Chỉ ghi dịch vụ trên đơn gốc đang chơi.');
            }
            $services = $this->prepareBookingServices($booking->venue, [$productId => $quantity]);
            $this->reserveServices($booking, $services, $staff, $requestId);
            $amount = $services[0]['total_price'];
            $booking->total_amount += $amount;
            $booking->final_amount += $amount;
            $paid = $booking->paidAmount();
            $booking->payment_status = $paid >= $booking->final_amount ? 'paid' : ($paid > 0 ? 'partially_paid' : 'unpaid');
            $booking->save();
        });
    }

    /**
     * Lock and validate products before a booking is created. The product
     * models are kept in the returned array so the surrounding transaction
     * can decrement stock only after the booking exists.
     */
    private function prepareBookingServices(Venue $venue, array $serviceItems): array
    {
        $prepared = [];
        foreach ($serviceItems as $productId => $quantity) {
            if (is_array($quantity)) {
                $productId = $quantity['product_id'] ?? $productId;
                $quantity = $quantity['quantity'] ?? 0;
            }

            $quantity = (int) $quantity;
            if ($quantity <= 0) {
                continue;
            }
            if ($quantity > 20) {
                throw new Exception('Số lượng mỗi dịch vụ không được vượt quá 20.');
            }

            $product = Product::query()
                ->whereKey((int) $productId)
                ->where('venue_id', $venue->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();
            if (! $product) {
                throw new Exception('Dịch vụ được chọn không thuộc cụm sân hoặc đã ngừng bán.');
            }
            if ((int) $product->stock_quantity < $quantity) {
                throw new Exception("{$product->name} chỉ còn {$product->stock_quantity}, không đủ số lượng.");
            }

            $unitPrice = (float) $product->selling_price;
            $prepared[] = [
                'product' => $product,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_price' => $unitPrice * $quantity,
            ];
        }

        return $prepared;
    }

    /** Restore stock for a booking that is cancelled or expires before use. */
    public function releaseServiceInventory(Booking $booking): void
    {
        $services = $booking->services()
            ->whereNull('inventory_released_at')
            ->lockForUpdate()
            ->get();

        foreach ($services as $service) {
            $product = Product::query()->whereKey($service->product_id)->lockForUpdate()->first();
            if ($product) {
                $product->increment('stock_quantity', $service->quantity);
                $product->movements()->create([
                    'type' => 'in_booking_release',
                    'quantity' => $service->quantity,
                    'reference_id' => $booking->booking_code,
                    'note' => 'Hoàn tồn dịch vụ do đơn hủy/hết hạn',
                    'created_by_user_id' => null,
                ]);
            }
            $service->update(['inventory_released_at' => now()]);
        }
    }

    /** Return a voucher use when its booking is cancelled or expires. */
    public function releaseVoucherRedemption(Booking $booking, string $reason): bool
    {
        $redemption = VoucherRedemption::query()
            ->where('booking_id', $booking->id)
            ->whereNull('released_at')
            ->lockForUpdate()
            ->first();

        if (! $redemption) {
            return false;
        }

        $voucher = Voucher::query()->whereKey($redemption->voucher_id)->lockForUpdate()->first();
        if ($voucher) {
            $voucher->used_count = max(0, (int) $voucher->used_count - 1);
            $voucher->save();
        }

        $redemption->update([
            'released_at' => now(),
            'release_reason' => $reason,
        ]);

        return true;
    }

    /**
     * Validate the slot grid selected by a customer.
     *
     * A booking may contain several courts, but slots on each individual
     * court must be adjacent and must not exceed the configured duration.
     * This also prevents hand-crafted requests from using arbitrary times
     * between the configured 30/60 minute grid.
     */
    private function normalizeAndValidateSlots(Venue $venue, string $date, array $slots, bool $allowStartAtNow = false): array
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new Exception('Ngày đặt sân không hợp lệ.');
        }

        try {
            $bookingDate = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (Exception) {
            throw new Exception('Ngày đặt sân không hợp lệ.');
        }

        if ($bookingDate->lt(Carbon::today())) {
            throw new Exception('Không thể đặt sân cho ngày trong quá khứ.');
        }
        if (! $allowStartAtNow && $venue->maximum_advance_days !== null
            && $bookingDate->gt(Carbon::today()->addDays((int) $venue->maximum_advance_days))) {
            throw new Exception('Cụm sân chỉ nhận đặt trước tối đa '.(int) $venue->maximum_advance_days.' ngày.');
        }

        $dayOfWeek = $bookingDate->dayOfWeek;
        $operatingHour = OperatingHour::query()
            ->where('venue_id', $venue->id)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        $openTime = (string) ($operatingHour?->open_time ?? $venue->opening_time ?? '06:00:00');
        $closeTime = (string) ($operatingHour?->close_time ?? $venue->closing_time ?? '23:00:00');
        if ($operatingHour?->is_closed) {
            throw new Exception('Cụm sân đóng cửa trong ngày đã chọn.');
        }

        $slotDuration = (int) ($venue->slot_duration_minutes ?? 60);
        $slotDuration = in_array($slotDuration, [30, 60], true) ? $slotDuration : 60;
        $openMinutes = $this->timeToMinutes($this->normalizeTime($openTime));
        $closeMinutes = $this->timeToMinutes($this->normalizeTime($closeTime));
        if ($closeMinutes <= $openMinutes) {
            $closeMinutes = $closeMinutes === 0 ? 24 * 60 : $closeMinutes + 24 * 60;
        }
        $maximumMinutes = max($slotDuration, (int) round((float) config('booking.max_duration_hours', 4) * 60));

        $normalized = [];
        $seen = [];
        foreach ($slots as $slot) {
            if (! is_array($slot)) {
                throw new Exception('Thông tin khung giờ đặt sân không hợp lệ.');
            }

            $courtId = (int) ($slot['court_id'] ?? 0);
            $court = Court::query()->find($courtId);
            if (! $court || (int) $court->venue_id !== (int) $venue->id) {
                throw new Exception('Sân con được chọn không thuộc cụm sân này.');
            }
            if (! $court->is_active) {
                throw new Exception("Sân {$court->name} hiện không hoạt động.");
            }

            try {
                $startTime = $this->normalizeTime((string) ($slot['start_time'] ?? ''));
                $endTime = $this->normalizeTime((string) ($slot['end_time'] ?? ''));
            } catch (Exception) {
                throw new Exception('Khung giờ đặt sân không hợp lệ.');
            }

            $startMinutes = $this->timeToMinutes($startTime);
            $endMinutes = $this->timeToMinutes($endTime);
            if ($endMinutes <= $startMinutes) {
                $endTime = CourtTime::normalizeEnd($startTime, $endTime);
                $endMinutes = CourtTime::minutes($endTime);
            }
            $durationMinutes = $endMinutes - $startMinutes;
            if ($allowStartAtNow ? ($durationMinutes < 30 || $durationMinutes % 30 !== 0) : $durationMinutes !== $slotDuration) {
                throw new Exception("Mỗi khung giờ phải kéo dài đúng {$slotDuration} phút.");
            }
            if ($startMinutes < $openMinutes || $endMinutes > $closeMinutes) {
                throw new Exception("Khung giờ {$startTime} - {$endTime} nằm ngoài giờ mở cửa.");
            }
            if (($startMinutes - $openMinutes) % ($allowStartAtNow ? 30 : $slotDuration) !== 0) {
                throw new Exception("Khung giờ phải bắt đầu theo bước {$slotDuration} phút của cụm sân.");
            }

            $slotStart = CourtTime::at($date, $startTime);
            $slotEnd = CourtTime::at($date, $endTime);
            $now = Carbon::now();
            // Walk-in staff may book a slot that is already underway, but only
            // while some of that slot remains. Online bookings still require a
            // strictly future start time.
            if ($allowStartAtNow ? $slotEnd->lte($now) : $slotStart->lte($now)) {
                throw new Exception('Không thể chọn khung giờ đã qua.');
            }

            $key = $courtId.':'.$startTime;
            if (isset($seen[$key])) {
                throw new Exception('Bạn đang chọn trùng một khung giờ trên cùng sân.');
            }
            $seen[$key] = true;
            $normalized[] = [
                'court_id' => $courtId,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ];
        }

        foreach (collect($normalized)->groupBy('court_id') as $courtSlots) {
            $courtSlots = $courtSlots->sortBy('start_time')->values();
            $totalMinutes = 0;
            $previousEnd = null;
            foreach ($courtSlots as $slot) {
                if ($previousEnd !== null && $slot['start_time'] !== $previousEnd) {
                    throw new Exception('Các khung giờ trên cùng một sân phải được chọn liên tiếp.');
                }
                $totalMinutes += $this->timeToMinutes($slot['end_time']) - $this->timeToMinutes($slot['start_time']);
                $previousEnd = $slot['end_time'];
            }

            if ($totalMinutes > $maximumMinutes) {
                $maximumHours = rtrim(rtrim(number_format($maximumMinutes / 60, 1, '.', ''), '0'), '.');
                throw new Exception("Mỗi sân chỉ được đặt tối đa {$maximumHours} giờ liên tiếp trong một lần.");
            }
            $minimumMinutes = max($slotDuration, (int) ($venue->minimum_booking_minutes ?? $slotDuration));
            if (! $allowStartAtNow && $totalMinutes < $minimumMinutes) {
                throw new Exception("Thời lượng đặt tối thiểu của cụm sân là {$minimumMinutes} phút.");
            }
        }

        return $normalized;
    }

    private function normalizeTime(string $time): string
    {
        try {
            $minutes = CourtTime::minutes($time);
        } catch (\InvalidArgumentException) {
            throw new Exception('Thời gian không hợp lệ.');
        }

        return CourtTime::format($minutes);
    }

    private function timeToMinutes(string $time): int
    {
        return CourtTime::minutes($time);
    }

    public function createWalkInBooking(
        User $staff,
        Venue $venue,
        Court $court,
        string $date,
        string $startTime,
        string $endTime,
        string $customerName,
        string $customerPhone,
        ?string $notes = null
    ): Booking {
        return DB::transaction(function () use ($staff, $venue, $court, $date, $startTime, $endTime, $customerName, $customerPhone, $notes) {
            $phone = trim($customerPhone);
            $name = trim($customerName);
            $booking = $this->createBooking($staff, $venue, $date, [
                ['court_id' => $court->id, 'start_time' => $startTime, 'end_time' => $endTime],
            ], $notes, null, 'cash', 'full', ['name' => $name, 'phone' => $phone], null, true);
            DB::table('venue_guest_contacts')->upsert([
                'venue_id' => $venue->id, 'phone' => $phone, 'name' => $name,
                'created_at' => now(), 'updated_at' => now(),
            ], ['venue_id', 'phone'], ['name', 'updated_at']);

            return $booking;
        });
    }

    private function extensionInterval(Booking $sourceBooking, BookingItem $lockedItem, int $additionalMinutes): array
    {
        $lastReservedEnd = (string) $sourceBooking->items()->where('court_id', $lockedItem->court_id)->max('end_time');
        $activeExtensionEnd = DB::table('booking_items as extension_items')
            ->join('bookings as extension_bookings', 'extension_bookings.id', '=', 'extension_items.booking_id')
            ->where('extension_bookings.parent_booking_id', $sourceBooking->id)
            ->whereRaw('COALESCE(extension_bookings.extension_source_court_id, extension_items.court_id) = ?', [$lockedItem->court_id])
            ->whereIn('extension_bookings.status', ['pending_payment', 'confirmed', 'checked_in'])
            ->max('extension_items.end_time');
        if ($activeExtensionEnd && $activeExtensionEnd > $lastReservedEnd) {
            $lastReservedEnd = (string) $activeExtensionEnd;
        }

        $date = $sourceBooking->booking_date->toDateString();
        $startAt = CourtTime::at($date, $lastReservedEnd);
        if ($startAt->lte(now())) {
            $startAt = now()->copy()->startOfMinute();
            $remainder = $startAt->minute % 30;
            $startAt->addMinutes($remainder === 0 ? 30 : 30 - $remainder)->second(0);
        }
        $endAt = $startAt->copy()->addMinutes($additionalMinutes);

        return [$date, $startAt, $endAt];
    }

    public function canExtendToday(Booking $booking): bool
    {
        if ($booking->status !== 'checked_in') {
            return false;
        }
        if ($booking->booking_date->isToday()) {
            return true;
        }
        if ($booking->booking_date->isFuture()) {
            return false;
        }

        $endTimes = $booking->items->map(fn ($item) => CourtTime::at(
            $booking->booking_date->toDateString(), (string) $item->end_time
        ));
        $extensionEnds = Booking::query()->where('parent_booking_id', $booking->id)
            ->whereIn('status', ['pending_payment', 'confirmed', 'checked_in'])
            ->with('items')->get()->flatMap(fn (Booking $extension) => $extension->items->map(fn ($item) => CourtTime::at(
                $extension->booking_date->toDateString(), (string) $item->end_time
            )));
        $lastEnd = $endTimes->merge($extensionEnds)->max();

        return $lastEnd?->isToday() && $lastEnd->gt(now());
    }

    public function createExtensionBooking(User $staff, BookingItem $sourceItem, int $additionalMinutes): Booking
    {
        if (! in_array($additionalMinutes, [30, 60, 90, 120], true)) {
            throw new Exception('Thời lượng gia hạn không hợp lệ.');
        }

        return DB::transaction(function () use ($staff, $sourceItem, $additionalMinutes) {
            $sourceBooking = Booking::with(['user', 'venue'])->whereKey($sourceItem->booking_id)->lockForUpdate()->firstOrFail();
            $lockedItem = BookingItem::whereKey($sourceItem->id)
                ->where('booking_id', $sourceBooking->id)->lockForUpdate()->firstOrFail();

            if ($sourceBooking->parent_booking_id || ! $this->canExtendToday($sourceBooking->load('items'))) {
                throw new Exception('Chỉ có thể gia hạn lượt chơi đang được check-in hôm nay.');
            }

            [$date, $startAt, $endAt] = $this->extensionInterval($sourceBooking, $lockedItem, $additionalMinutes);

            $customerName = $sourceBooking->customer_name ?? $sourceBooking->user?->name ?? 'Khách đặt tại quầy';
            $customerPhone = $sourceBooking->customer_phone ?? $sourceBooking->user?->phone ?? 'N/A';
            $extension = $this->createBooking(
                $staff,
                $sourceBooking->venue,
                $date,
                [[
                    'court_id' => $lockedItem->court_id,
                    'start_time' => CourtTime::format((int) Carbon::parse($date)->startOfDay()->diffInMinutes($startAt)),
                    'end_time' => CourtTime::format((int) Carbon::parse($date)->startOfDay()->diffInMinutes($endAt)),
                ]],
                'Gia hạn từ đơn '.$sourceBooking->booking_code,
                null,
                'cash',
                'full',
                ['name' => $customerName, 'phone' => $customerPhone],
                $sourceBooking->id,
                true
            );

            $extension->forceFill(['user_id' => $sourceBooking->user_id, 'extension_source_court_id' => $lockedItem->court_id])->save();
            $extension->statusHistories()->latest('id')->update([
                'reason' => 'Nhân viên gia hạn từ đơn '.$sourceBooking->booking_code,
            ]);

            return $extension;
        });
    }

    /** List available courts and starts for this booking's fixed duration. */
    public function availableRescheduleSlots(Booking $booking, string $date): array
    {
        $booking->loadMissing(['items', 'venue']);
        $item = $booking->items->first();
        if ($booking->items->count() !== 1 || ! $item || (int) $item->duration_minutes < 1) {
            return [];
        }

        $duration = (int) $item->duration_minutes;
        $options = [];
        $courts = Court::query()
            ->where('venue_id', $booking->venue_id)
            ->where('is_active', true)
            ->orderBy('court_number')
            ->get();

        foreach ($courts as $court) {
            foreach ($this->availabilityService->getCourtSlots($court, $date) as $slot) {
                $startTime = (string) $slot['start_time'];
                $endTime = CourtTime::format(CourtTime::minutes($startTime) + $duration);

                // Exclude this booking while checking so its existing slot can
                // remain selectable, but reject every other booking/hold and maintenance window.
                if (! $this->availabilityService->isSlotAvailable(
                    (int) $court->id,
                    $date,
                    $startTime,
                    $endTime,
                    (int) $booking->id
                )) {
                    continue;
                }

                $pricing = $this->pricingService->calculateSlotPrice($court, $date, $startTime, $endTime);
                $options[] = [
                    'court_id' => (int) $court->id,
                    'court_name' => $court->name,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'display_time' => CourtTime::display($startTime).' - '.CourtTime::display($endTime),
                    'price' => (float) $pricing['amount'],
                    'formatted_price' => number_format((float) $pricing['amount'], 0, ',', '.').' đ',
                ];
            }
        }

        return $options;
    }

    public function reschedule(
        Booking $booking,
        User $actor,
        int $courtId,
        string $date,
        string $startTime,
        ?string $note = null,
        string $actorLabel = 'QTV sân',
        bool $writeAdminNote = true
    ): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $courtId, $date, $startTime, $note, $actorLabel, $writeAdminNote) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (! in_array($booking->status, ['pending_payment', 'confirmed'], true)) {
                throw new Exception('Chỉ đổi được đơn đang chờ thanh toán hoặc đã xác nhận.');
            }

            $items = $booking->items()->get();
            if ($items->count() !== 1) {
                throw new Exception('Chỉ đổi lịch được đơn có một khung giờ. Hãy hủy và tạo đơn mới.');
            }

            $court = Court::whereKey($courtId)->where('venue_id', $booking->venue_id)->lockForUpdate()->first();
            if (! $court) {
                throw new Exception('Sân con không thuộc cụm sân của đơn.');
            }

            $item = $items->first();
            $start = Carbon::parse("{$date} {$startTime}");
            $end = $start->copy()->addMinutes((int) $item->duration_minutes);
            $dayStart = Carbon::parse($date)->startOfDay();
            $endTime = CourtTime::format((int) $dayStart->diffInMinutes($end));

            if (! $this->availabilityService->isSlotAvailable($court->id, $date, $start->format('H:i:s'), $endTime, $booking->id)) {
                throw new Exception("Sân {$court->name} không trống vào {$start->format('H:i')} - ".CourtTime::display($endTime)." ngày {$start->format('d/m/Y')}.");
            }

            $oldSlot = $booking->booking_date->format('d/m/Y').' '.substr($item->start_time, 0, 5).'-'.substr($item->end_time, 0, 5);
            $pricing = $this->pricingService->calculateSlotPrice($court, $date, $start->format('H:i:s'), $endTime);
            $priceDifference = round($pricing['amount'] - (float) $item->amount, 2);
            if ($priceDifference !== 0.0) {
                $this->applyReschedulePrice($booking, $priceDifference);
            }

            $item->update([
                'court_id' => $court->id,
                'start_time' => $start->format('H:i:s'),
                'end_time' => $endTime,
                'hourly_rate' => $pricing['hourly_rate'],
                'amount' => $pricing['amount'],
            ]);
            $booking->update([
                'booking_date' => $date,
                'admin_note' => $writeAdminNote ? ($note ?? $booking->admin_note) : $booking->admin_note,
            ]);
            $booking->statusHistories()->create([
                'old_status' => $booking->status,
                'new_status' => $booking->status,
                'changed_by_user_id' => $actor->id,
                'reason' => "Đổi lịch bởi {$actorLabel} từ {$oldSlot} sang {$court->name} {$start->format('d/m/Y H:i')}-".CourtTime::display($endTime).($note ? " | {$note}" : ''),
            ]);

            return $booking->fresh(['items.court', 'user', 'venue']);
        }, 3);
    }

    private function applyReschedulePrice(Booking $booking, float $difference): void
    {
        $payments = $booking->paymentTransactions()->orderBy('id')->lockForUpdate()->get();
        $pending = $payments->where('status', 'pending');
        if ($payments->contains('status', 'processing') || $pending->contains(
            fn (PaymentTransaction $payment) => ! in_array($payment->gateway, ['cash'], true)
        )) {
            throw new Exception('Đơn có giao dịch trực tuyến chưa kết thúc. Hãy đối soát giao dịch trước khi đổi sang khung giờ khác giá.');
        }
        if ($booking->invoice()->exists()) {
            throw new Exception('Đơn đã có hóa đơn. Cần xử lý điều chỉnh hóa đơn trước khi đổi sang khung giờ khác giá.');
        }

        $total = round((float) $booking->total_amount + $difference, 2);
        $final = max(0, round($total - (float) $booking->discount_amount, 2));
        $paid = round((float) $payments->where('status', 'succeeded')->sum('amount'), 2);
        if ($paid > $final) {
            throw new Exception('Tiền đã thu vượt giá mới. Cần xử lý khoản hoàn trước khi đổi lịch.');
        }

        $balance = round($final - $paid, 2);
        $deposit = $paid > 0 ? $booking->deposit_amount : min($final, round($final * (float) $booking->deposit_percentage / 100));
        $booking->update([
            'total_amount' => $total,
            'final_amount' => $final,
            'deposit_amount' => $deposit,
            'payment_status' => $balance <= 0 ? 'paid' : ($paid > 0 ? 'partially_paid' : 'unpaid'),
        ]);
        foreach ($pending as $payment) {
            $payment->update($balance > 0 ? ['amount' => $balance] : ['status' => 'cancelled']);
        }
        if ($balance <= 0) {
            $booking->update(['status' => 'confirmed']);
            $this->issueInvoice($booking);
        }
    }

    /**
     * Đánh dấu khách không đến sau khi giờ chơi đã bắt đầu.
     */
    public function markNoShow(Booking $booking, User $admin): Booking
    {
        return DB::transaction(function () use ($booking, $admin) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $startsAt = $this->cancellationPolicy($booking)['starts_at'];
            if ($booking->status !== 'confirmed') {
                throw new Exception('Chỉ đánh dấu không đến cho đơn đã xác nhận và chưa check-in.');
            }
            if (! $startsAt || $startsAt->isFuture()) {
                throw new Exception('Chưa đến giờ chơi nên chưa thể đánh dấu khách không đến.');
            }

            $booking->update(['status' => 'no_show']);
            $booking->statusHistories()->create([
                'old_status' => 'confirmed',
                'new_status' => 'no_show',
                'changed_by_user_id' => $admin->id,
                'reason' => 'Khách không đến sân',
            ]);

            return $booking;
        });
    }

    /**
     * Ghi nhận một khoản khách trả tại sân (tiền mặt hoặc chuyển khoản), cập nhật công nợ ngay.
     */
    public function recordPayment(Booking $booking, User $staff, float $amount, string $method, ?string $requestId = null): PaymentTransaction
    {
        if (! in_array($method, ['cash', 'transfer'], true)) {
            throw new Exception('Phương thức thu tiền không hợp lệ.');
        }

        return DB::transaction(function () use ($booking, $staff, $amount, $method, $requestId) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $wasPending = $booking->status === 'pending_payment';
            if (in_array($booking->status, ['cancelled', 'expired'], true)) {
                throw new Exception('Không thể thu tiền cho đơn đã hủy hoặc hết hạn.');
            }

            if ($requestId && ($existing = $booking->paymentTransactions()->where('desk_request_id', $requestId)->first())) {
                return $existing;
            }
            $outstanding = $booking->outstandingAmount();
            if ($amount <= 0 || $amount > $outstanding) {
                throw new Exception('Số tiền thu phải lớn hơn 0 và không vượt quá số còn nợ ('.number_format($outstanding, 0, ',', '.').' đ).');
            }

            // Khoản chờ thanh toán tại quầy cũ được thay bằng khoản thu thực tế này.
            PaymentTransaction::where('booking_id', $booking->id)
                ->whereIn('gateway', ['cash', 'vietqr'])
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            $payment = PaymentTransaction::create([
                'received_by_user_id' => $staff->id,
                'desk_request_id' => $requestId,
                'transaction_code' => 'GS'.$booking->id.'-'.Str::upper(Str::random(12)),
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id ?? $staff->id,
                'gateway' => $method,
                'payment_phase' => 'balance',
                'amount' => $amount,
                'currency' => 'VND',
                'status' => 'succeeded',
                'paid_at' => now(),
            ]);

            $booking->update([
                'payment_status' => $booking->outstandingAmount() <= 0 ? 'paid' : 'partially_paid',
                'status' => $booking->status === 'pending_payment' ? 'confirmed' : $booking->status,
            ]);

            if ($booking->payment_status === 'paid') {
                $this->invoiceService->issueForBooking($booking, $payment);
            }

            if ($wasPending && $booking->status === 'confirmed') {
                $this->notifier->confirmed($booking);
            }

            return $payment;
        });
    }

    public function issueInvoice(Booking $booking, ?PaymentTransaction $payment = null): Invoice
    {
        return $this->invoiceService->issueForBooking($booking, $payment);
    }

    public function cancellationPolicy(Booking $booking, bool $customerCancellation = false): array
    {
        $items = $booking->relationLoaded('items') ? $booking->items : $booking->items()->get();
        $startsAt = $items
            ->map(fn ($item) => CourtTime::at($booking->booking_date->toDateString(), (string) $item->start_time))
            ->sort()
            ->first();

        $venue = $booking->relationLoaded('venue') ? $booking->venue : $booking->venue()->first();
        $defaultCutoffHours = PlatformSetting::read('booking_cancel_cutoff_hours', (int) config('booking.cancellation.cutoff_hours', 24));
        $defaultRefundPercentage = PlatformSetting::read('booking_refund_percentage', (float) config('booking.cancellation.refund_percentage', 100));
        $rules = collect();
        if (! $customerCancellation && $venue) {
            $venuePolicies = $venue->relationLoaded('cancellationPolicies')
                ? $venue->cancellationPolicies
                : $venue->cancellationPolicies()->get();
            $rules = $venuePolicies->map(fn ($policy): array => [
                'min_hours_before_start' => (int) $policy->min_hours_before_start,
                'refund_percentage' => min(100, max(0, (float) $policy->refund_percentage)),
            ])->sortByDesc('min_hours_before_start')->values();
        }

        // KH25 has a fixed customer cancellation rule. Venue-configured rules
        // continue to apply to staff/admin cancellations.
        if ($customerCancellation) {
            $rules = collect([[
                'min_hours_before_start' => self::CUSTOMER_REFUND_CUTOFF_HOURS,
                'refund_percentage' => self::CUSTOMER_REFUND_PERCENTAGE,
            ]]);
        }

        // Keep the old single-rule columns and global settings as a fallback
        // for venues that have not configured the new policy table yet.
        if ($rules->isEmpty()) {
            $cutoffHours = max(0, (int) ($venue?->cancellation_cutoff_hours ?? $defaultCutoffHours));
            $refundPercentage = min(100, max(0, (float) ($venue?->cancellation_refund_percentage ?? $defaultRefundPercentage)));
            $rules = collect([[
                'min_hours_before_start' => $cutoffHours,
                'refund_percentage' => $refundPercentage,
            ]]);
        }
        $cutoffHours = (int) $rules->min('min_hours_before_start');

        if (! $startsAt) {
            return [
                'can_cancel' => false,
                'refund_eligible' => false,
                'refund_percentage' => 0,
                'cutoff_hours' => $cutoffHours,
                'starts_at' => null,
                'hours_until_start' => 0,
                'matched_rule' => null,
                'rules' => $rules->all(),
                'message' => 'Không thể xác định khung giờ để kiểm tra điều kiện hủy.',
            ];
        }

        $now = now();
        $canCancel = $startsAt->gt($now);
        $hoursUntilStart = round(($startsAt->getTimestamp() - $now->getTimestamp()) / 3600, 2);
        $matchedRule = $rules->first(fn (array $rule): bool => $hoursUntilStart >= $rule['min_hours_before_start']);
        $refundPercentage = $matchedRule ? (float) $matchedRule['refund_percentage'] : 0.0;
        $refundEligible = $canCancel && $matchedRule !== null && $refundPercentage > 0;
        $message = ! $canCancel
            ? 'Không thể hủy sau khi khung giờ đã bắt đầu.'
            : ($matchedRule === null
                ? "Có thể hủy, nhưng thời gian còn lại chưa đạt mốc hoàn thấp nhất ({$cutoffHours} giờ), nên được hoàn 0%."
                : ($refundPercentage > 0
                    ? "Nếu hủy ngay, khoản đã thanh toán sẽ được hoàn {$refundPercentage}% theo mốc hủy trước {$matchedRule['min_hours_before_start']} giờ."
                    : "Mốc hủy trước {$matchedRule['min_hours_before_start']} giờ hiện quy định hoàn 0%."));

        return [
            'can_cancel' => $canCancel,
            'refund_eligible' => $refundEligible,
            'refund_percentage' => $refundEligible ? $refundPercentage : 0,
            'cutoff_hours' => $cutoffHours,
            'starts_at' => $startsAt,
            'hours_until_start' => max(0, $hoursUntilStart),
            'matched_rule' => $matchedRule,
            'rules' => $rules->all(),
            'message' => ! $canCancel
                ? 'Không thể hủy sau khi khung giờ đã bắt đầu.'
                : ($refundEligible
                    ? "Nếu hủy ngay, hệ thống sẽ tạo yêu cầu hoàn {$refundPercentage}% số tiền đã thanh toán để quản trị viên duyệt và xử lý."
                    : "Có thể hủy, nhưng do hủy trong vòng {$cutoffHours} giờ trước giờ bắt đầu nên không được hoàn tiền."),
        ];
    }

    private function createAutomaticRefund(Booking $booking, PaymentTransaction $payment, float $amount, string $reason): Refund
    {
        $refund = Refund::create([
            'booking_id' => $booking->id,
            'payment_transaction_id' => $payment->id,
            'amount' => $amount,
            'reason' => $reason,
            'status' => 'pending',
        ]);

        if (! $booking->user_id) {
            throw new Exception('Không xác định được tài khoản nhận hoàn tiền vào ví.');
        }

        $wallet = WalletAccount::where('user_id', $booking->user_id)->lockForUpdate()->first();
        if (! $wallet) {
            $wallet = WalletAccount::create([
                'user_id' => $booking->user_id,
                'balance' => 0,
                'frozen_balance' => 0,
                'currency' => 'VND',
                'status' => 'active',
            ]);
        }
        if ($wallet->status !== 'active') {
            throw new Exception('Ví GoSport của khách đang bị khóa nên chưa thể hoàn tiền.');
        }

        $balanceAfter = (float) $wallet->balance + $amount;
        $wallet->update(['balance' => $balanceAfter]);
        $wallet->ledgerEntries()->create([
            'type' => 'refund',
            'amount' => $amount,
            'balance_after' => $balanceAfter,
            'description' => 'Hoàn tự động đơn đặt sân '.$booking->booking_code,
            'reference_id' => 'REFUND-'.$refund->id,
        ]);

        $refund->update([
            'status' => 'processed',
            'processed_at' => now(),
        ]);
        DB::table('payment_events')->insert([
            'payment_transaction_id' => $payment->id,
            'event_type' => 'refund_processed',
            'payload' => json_encode([
                'refund_id' => $refund->id,
                'booking_code' => $booking->booking_code,
                'amount' => $amount,
                'source_gateway' => $payment->gateway,
                'destination' => 'wallet',
                'automatic' => true,
                'reason' => $reason,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $refund->refresh();
    }

    /**
     * Cancel booking, release time slot, and record status history.
     */
    public function cancelBooking(Booking $booking, User $user, string $reason, bool $customerCancellation = false): array
    {
        return DB::transaction(function () use ($booking, $user, $reason, $customerCancellation) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status === 'cancelled') {
                return ['success' => false, 'message' => 'Đơn đặt sân này đã được hủy trước đó.'];
            }
            if (! in_array($booking->status, ['pending_payment', 'confirmed'], true)) {
                return ['success' => false, 'message' => 'Chỉ có thể hủy đơn đang chờ thanh toán hoặc đã xác nhận.'];
            }

            $items = $booking->items()->orderBy('start_time')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                return ['success' => false, 'message' => 'Không tìm thấy khung giờ của đơn để xác thực việc hủy.'];
            }

            $policy = $this->cancellationPolicy($booking->setRelation('items', $items), $customerCancellation);
            if (! $policy['can_cancel']) {
                return ['success' => false, 'message' => $policy['message']];
            }

            $oldStatus = $booking->status;

            $payments = PaymentTransaction::where('booking_id', $booking->id)
                ->orderBy('id')->lockForUpdate()->get();

            $refundTotal = 0.00;
            foreach ($payments as $payment) {
                if (in_array($payment->status, ['pending', 'processing'], true)) {
                    $payment->update(['status' => 'cancelled']);

                    continue;
                }

                if ($payment->status !== 'succeeded' || (float) $payment->amount <= 0) {
                    continue;
                }

                if (! $policy['refund_eligible']) {
                    continue;
                }

                $refundAmount = round((float) $payment->amount * $policy['refund_percentage'] / 100, 2);
                if ($refundAmount <= 0) {
                    continue;
                }

                $refundTotal += $refundAmount;
                $refundId = DB::table('refunds')->insertGetId([
                    'booking_id' => $booking->id,
                    'payment_transaction_id' => $payment->id,
                    'amount' => $refundAmount,
                    'reason' => $reason,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('payment_events')->insert([
                    'payment_transaction_id' => $payment->id,
                    'event_type' => 'refund_requested',
                    'payload' => json_encode([
                        'refund_id' => $refundId,
                        'booking_code' => $booking->booking_code,
                        'amount' => $refundAmount,
                        'reason' => $reason,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $booking->update(['status' => 'cancelled']);
            $voucherReturned = $this->releaseVoucherRedemption($booking, 'Đơn đặt sân đã được hủy thành công.');
            $this->releaseServiceInventory($booking);

            $historyReason = $reason.($refundTotal > 0
                ? ' | Yêu cầu hoàn '.number_format($refundTotal, 2, '.', '').' đang chờ admin duyệt theo chính sách.'
                : ' | Không hoàn tiền theo chính sách.');
            $booking->statusHistories()->create([
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'changed_by_user_id' => $user->id,
                'reason' => $historyReason,
            ]);

            $message = 'Đã hủy đơn đặt sân. Khung giờ đã được giải phóng.';
            if ($refundTotal > 0) {
                $message .= ' Yêu cầu hoàn '.number_format($refundTotal, 0, ',', '.').' đ đang chờ quản trị viên duyệt và xử lý.';
            } elseif (! $payments->contains(fn (PaymentTransaction $payment) => $payment->status === 'succeeded' && (float) $payment->amount > 0)) {
                $message .= ' Đơn chưa phát sinh khoản thanh toán thành công nên không có khoản hoàn tiền.';
            } elseif (! $policy['refund_eligible']) {
                $message .= ' '.$policy['message'];
            } else {
                $message .= ' Không phát sinh khoản hoàn tiền theo chính sách.';
            }
            if ($voucherReturned) {
                $message .= ' Voucher đã được hoàn lại vào kho voucher của bạn.';
            }

            return [
                'success' => true,
                'message' => $message,
                'refund_amount' => $refundTotal,
                'voucher_returned' => $voucherReturned,
                'booking' => $booking,
            ];
        });
    }

    /**
     * Cancel a booking because the venue or court is being taken offline.
     * Facility-initiated cancellations bypass the customer cancellation cutoff.
     */
    public function cancelBookingForVenueOperation(Booking $booking, User $user, string $reason): array
    {
        return DB::transaction(function () use ($booking, $user, $reason) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status === 'cancelled') {
                return ['success' => false, 'message' => 'Đơn đã được hủy trước đó.'];
            }

            if (! in_array($booking->status, ['pending_payment', 'confirmed'], true)) {
                return ['success' => false, 'message' => 'Đơn không còn ở trạng thái có thể hủy theo kế hoạch.'];
            }

            $items = $booking->items()->orderBy('start_time')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                return ['success' => false, 'message' => 'Đơn không có khung giờ để hủy.'];
            }

            $venue = $booking->relationLoaded('venue') ? $booking->venue : $booking->venue()->first();
            $defaultRefundPercentage = PlatformSetting::read('booking_refund_percentage', (float) config('booking.cancellation.refund_percentage', 100));
            $refundPercentage = min(100, max(0, (float) ($venue?->cancellation_refund_percentage ?? $defaultRefundPercentage)));
            $payments = PaymentTransaction::where('booking_id', $booking->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $refundTotal = 0.00;

            foreach ($payments as $payment) {
                if (in_array($payment->status, ['pending', 'processing'], true)) {
                    $payment->update(['status' => 'cancelled']);

                    continue;
                }

                if ($payment->status !== 'succeeded' || (float) $payment->amount <= 0) {
                    continue;
                }

                $refundAmount = round((float) $payment->amount * $refundPercentage / 100, 2);
                if ($refundAmount <= 0 || DB::table('refunds')
                    ->where('payment_transaction_id', $payment->id)
                    ->whereIn('status', ['pending', 'approved', 'processed'])
                    ->exists()) {
                    continue;
                }

                $refundTotal += $refundAmount;
                $this->createAutomaticRefund($booking, $payment, $refundAmount, $reason);
            }

            $oldStatus = $booking->status;
            $booking->update(['status' => 'cancelled']);
            $this->releaseVoucherRedemption($booking, 'Đơn bị hủy do sân ngừng hoạt động theo kế hoạch.');
            $this->releaseServiceInventory($booking);
            $booking->statusHistories()->create([
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'changed_by_user_id' => $user->id,
                'reason' => $reason.' | Hủy do sân ngưng hoạt động theo kế hoạch. '.($refundTotal > 0
                    ? 'Đã tự động hoàn tiền.'
                    : 'Không phát sinh khoản thanh toán thành công.'),
            ]);

            return [
                'success' => true,
                'refund_amount' => $refundTotal,
                'booking' => $booking,
            ];
        });
    }
}
