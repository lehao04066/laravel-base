<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\OperatingHour;
use App\Models\Product;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\VoucherRedemption;
use App\Models\Venue;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    protected CourtAvailabilityService $availabilityService;
    protected PricingService $pricingService;
    protected VoucherService $voucherService;
    protected InvoiceService $invoiceService;

    public function __construct(
        CourtAvailabilityService $availabilityService,
        PricingService $pricingService,
        VoucherService $voucherService,
        InvoiceService $invoiceService
    ) {
        $this->availabilityService = $availabilityService;
        $this->pricingService = $pricingService;
        $this->voucherService = $voucherService;
        $this->invoiceService = $invoiceService;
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
        string $paymentMode = 'deposit',
        ?array $walkInCustomer = null,
        ?int $parentBookingId = null,
        bool $allowStartAtNow = false,
        ?array $serviceItems = null
    ): Booking {
        if (empty($slots)) {
            throw new Exception("Vui lòng chọn ít nhất một khung giờ đặt sân.");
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

        if (! in_array($paymentMethod, ['wallet', 'vnpay', 'cash'], true)) {
            throw new Exception('Phương thức thanh toán không hợp lệ.');
        }
        if (! in_array($paymentMode, ['deposit', 'full'], true)) {
            throw new Exception('Hình thức thanh toán không hợp lệ.');
        }
        if ($paymentMode === 'deposit' && $paymentMethod === 'cash') {
            throw new Exception('Đặt cọc cần thanh toán bằng Ví GoSport hoặc VNPay.');
        }
        if ($walkInCustomer !== null && ($paymentMethod !== 'cash' || $paymentMode !== 'full')) {
            throw new Exception('Đơn đặt tại quầy cần được ghi nhận thanh toán tiền mặt toàn bộ.');
        }
        if ($walkInCustomer !== null && (trim((string) ($walkInCustomer['name'] ?? '')) === '' || trim((string) ($walkInCustomer['phone'] ?? '')) === '')) {
            throw new Exception('Vui lòng nhập tên và số điện thoại khách hàng.');
        }

        return DB::transaction(function () use ($user, $venue, $date, $slots, $notes, $voucherCode, $paymentMethod, $paymentMode, $walkInCustomer, $parentBookingId, $allowStartAtNow, $serviceItems) {
            $totalAmount = 0.00;
            $itemsData = [];

            foreach ($slots as $slot) {
                $courtId = (int)$slot['court_id'];
                $startTime = strlen($slot['start_time']) === 5 ? $slot['start_time'] . ':00' : $slot['start_time'];
                $endTime = strlen($slot['end_time']) === 5 ? $slot['end_time'] . ':00' : $slot['end_time'];

                // 1. Lock court row to prevent race conditions / double bookings
                $court = Court::where('id', $courtId)->lockForUpdate()->firstOrFail();

                // 2. Strict backend availability check
                if (!$this->availabilityService->isSlotAvailable($courtId, $date, $startTime, $endTime, null, $allowStartAtNow)) {
                    throw new Exception("Sân {$court->name} vào khung giờ {$startTime} - {$endTime} không khả dụng hoặc vừa có người đặt.");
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

            // 5. Generate unique booking code & check-in token
            $bookingCode = 'GS-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            $checkInToken = 'GSCK-' . Str::uuid()->toString();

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
                'gateway' => $paymentMethod,
                'payment_phase' => $paymentMode === 'deposit' && ! $isFullyPaidAtCreation ? 'deposit' : 'full',
                'amount' => $amountDueNow,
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
            foreach ($bookingServices as $service) {
                /** @var Product $product */
                $product = $service['product'];
                $product->decrement('stock_quantity', $service['quantity']);
                $booking->services()->create([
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

            // 9. Record initial status history
            $booking->statusHistories()->create([
                'old_status' => null,
                'new_status' => $booking->status,
                'changed_by_user_id' => $user->id,
                'reason' => $paymentMode === 'deposit'
                    ? ($paymentMethod === 'wallet' ? 'Đặt sân và thanh toán cọc bằng Ví GoSport' : 'Đặt sân, chờ thanh toán cọc VNPay')
                    : ($walkInCustomer !== null ? 'Nhân viên tạo đơn trực tiếp tại quầy'
                        : ($paymentMethod === 'wallet' ? 'Đặt sân và thanh toán đủ bằng Ví GoSport' : ($paymentMethod === 'vnpay' ? 'Đặt sân, chờ thanh toán đủ qua VNPay' : 'Đặt sân, thanh toán tiền mặt tại sân'))),
            ]);

            if ($booking->payment_status === 'paid') {
                $this->invoiceService->issueForBooking($booking, $payment);
            }

            return $booking;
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
            $durationMinutes = $endMinutes - $startMinutes;
            if ($durationMinutes !== $slotDuration) {
                throw new Exception("Mỗi khung giờ phải kéo dài đúng {$slotDuration} phút.");
            }
            if ($startMinutes < $openMinutes || $endMinutes > $closeMinutes) {
                throw new Exception("Khung giờ {$startTime} - {$endTime} nằm ngoài giờ mở cửa.");
            }
            if (($startMinutes - $openMinutes) % $slotDuration !== 0) {
                throw new Exception("Khung giờ phải bắt đầu theo bước {$slotDuration} phút của cụm sân.");
            }

            $slotStart = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$startTime}");
            if ($allowStartAtNow ? $slotStart->lt(Carbon::now()) : $slotStart->lte(Carbon::now())) {
                throw new Exception('Không thể chọn khung giờ đã qua.');
            }

            $key = $courtId . ':' . $startTime;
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
        }

        return $normalized;
    }

    private function normalizeTime(string $time): string
    {
        if (! preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $time)) {
            throw new Exception('Thời gian không hợp lệ.');
        }

        $format = strlen($time) === 5 ? 'H:i' : 'H:i:s';
        $parsed = Carbon::createFromFormat($format, $time);
        if (! $parsed || $parsed->format($format) !== $time) {
            throw new Exception('Thời gian không hợp lệ.');
        }

        return $parsed->format('H:i:s');
    }

    private function timeToMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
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
        return $this->createBooking(
            $staff,
            $venue,
            $date,
            [['court_id' => $court->id, 'start_time' => $startTime, 'end_time' => $endTime]],
            $notes,
            null,
            'cash',
            'full',
            ['name' => trim($customerName), 'phone' => trim($customerPhone)]
        );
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

            if ($sourceBooking->status !== 'checked_in' || ! $sourceBooking->booking_date->isToday()) {
                throw new Exception('Chỉ có thể gia hạn đơn đang check-in trong ngày hôm nay.');
            }

            $lastReservedEnd = (string) $lockedItem->end_time;
            $activeExtensionEnd = DB::table('booking_items as extension_items')
                ->join('bookings as extension_bookings', 'extension_bookings.id', '=', 'extension_items.booking_id')
                ->where('extension_bookings.parent_booking_id', $sourceBooking->id)
                ->where('extension_items.court_id', $lockedItem->court_id)
                ->whereIn('extension_bookings.status', ['pending_payment', 'confirmed', 'checked_in'])
                ->max('extension_items.end_time');
            if ($activeExtensionEnd && $activeExtensionEnd > $lastReservedEnd) {
                $lastReservedEnd = (string) $activeExtensionEnd;
            }

            $date = $sourceBooking->booking_date->toDateString();
            $startAt = Carbon::parse($date.' '.$lastReservedEnd);
            if ($startAt->lte(now())) {
                $startAt = now()->copy()->startOfMinute();
                $remainder = $startAt->minute % 30;
                $startAt->addMinutes($remainder === 0 ? 30 : 30 - $remainder)->second(0);
            }
            $endAt = $startAt->copy()->addMinutes($additionalMinutes);
            if ($endAt->toDateString() !== $date) {
                throw new Exception('Không thể gia hạn vượt quá ngày hoạt động hiện tại.');
            }

            $customerName = $sourceBooking->customer_name ?? $sourceBooking->user?->name ?? 'Khách đặt tại quầy';
            $customerPhone = $sourceBooking->customer_phone ?? $sourceBooking->user?->phone ?? 'N/A';
            $extension = $this->createBooking(
                $staff,
                $sourceBooking->venue,
                $date,
                [[
                    'court_id' => $lockedItem->court_id,
                    'start_time' => $startAt->format('H:i'),
                    'end_time' => $endAt->format('H:i'),
                ]],
                'Gia hạn từ đơn '.$sourceBooking->booking_code,
                null,
                'cash',
                'full',
                ['name' => $customerName, 'phone' => $customerPhone],
                $sourceBooking->id,
                true
            );

            $extension->update(['user_id' => $sourceBooking->user_id]);
            $extension->statusHistories()->latest('id')->update([
                'reason' => 'Nhân viên gia hạn từ đơn '.$sourceBooking->booking_code,
            ]);

            return $extension;
        });
    }

    /**
     * QTV sân đổi đơn sang sân/ngày/giờ khác, giữ nguyên thời lượng và số tiền.
     */
    public function reschedule(Booking $booking, User $admin, int $courtId, string $date, string $startTime, ?string $note = null): Booking
    {
        return DB::transaction(function () use ($booking, $admin, $courtId, $date, $startTime, $note) {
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
            if (! $end->isSameDay($start)) {
                throw new Exception('Khung giờ mới vượt quá ngày đã chọn.');
            }

            if (! $this->availabilityService->isSlotAvailable($court->id, $date, $start->format('H:i:s'), $end->format('H:i:s'), $booking->id)) {
                throw new Exception("Sân {$court->name} không trống vào {$start->format('H:i')} - {$end->format('H:i')} ngày {$start->format('d/m/Y')}.");
            }

            $oldSlot = $booking->booking_date->format('d/m/Y').' '.substr($item->start_time, 0, 5).'-'.substr($item->end_time, 0, 5);
            $item->update([
                'court_id' => $court->id,
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
            ]);
            $booking->update([
                'booking_date' => $date,
                'admin_note' => $note ?? $booking->admin_note,
            ]);
            $booking->statusHistories()->create([
                'old_status' => $booking->status,
                'new_status' => $booking->status,
                'changed_by_user_id' => $admin->id,
                'reason' => "Đổi lịch từ {$oldSlot} sang {$court->name} {$start->format('d/m/Y H:i')}-{$end->format('H:i')}".($note ? " | {$note}" : ''),
            ]);

            return $booking->fresh(['items.court', 'user', 'venue']);
        });
    }

    /**
     * Đánh dấu khách không đến sau khi giờ chơi đã bắt đầu.
     */
    public function markNoShow(Booking $booking, User $admin): Booking
    {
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
    }

    /**
     * Ghi nhận một khoản khách trả tại sân (tiền mặt hoặc chuyển khoản), cập nhật công nợ ngay.
     */
    public function recordPayment(Booking $booking, User $staff, float $amount, string $method): PaymentTransaction
    {
        if (! in_array($method, ['cash', 'transfer'], true)) {
            throw new Exception('Phương thức thu tiền không hợp lệ.');
        }

        return DB::transaction(function () use ($booking, $staff, $amount, $method) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (in_array($booking->status, ['cancelled', 'expired'], true)) {
                throw new Exception('Không thể thu tiền cho đơn đã hủy hoặc hết hạn.');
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

            return $payment;
        });
    }

    public function issueInvoice(Booking $booking, ?PaymentTransaction $payment = null): Invoice
    {
        return $this->invoiceService->issueForBooking($booking, $payment);
    }

    public function cancellationPolicy(Booking $booking): array
    {
        $items = $booking->relationLoaded('items') ? $booking->items : $booking->items()->get();
        $startsAt = $items
            ->map(fn ($item) => Carbon::parse($booking->booking_date->toDateString().' '.$item->start_time))
            ->sort()
            ->first();

        $cutoffHours = max(0, (int) config('booking.cancellation.cutoff_hours', 24));
        $fullRefundPercentage = min(100, max(0, (float) config('booking.cancellation.refund_percentage', 100)));
        $lateRefundPercentage = min(100, max(0, (float) config('booking.cancellation.late_refund_percentage', 0)));

        if (!$startsAt) {
            return [
                'can_cancel' => false,
                'refund_eligible' => false,
                'refund_percentage' => 0,
                'cutoff_hours' => $cutoffHours,
                'full_refund_percentage' => $fullRefundPercentage,
                'late_refund_percentage' => $lateRefundPercentage,
                'starts_at' => null,
                'message' => 'Không thể xác định khung giờ để kiểm tra điều kiện hủy.',
            ];
        }

        $now = now();
        $canCancel = $startsAt->gt($now);
        $fullRefundEligible = $canCancel && $startsAt->gte($now->copy()->addHours($cutoffHours));
        $refundPercentage = $fullRefundEligible ? $fullRefundPercentage : $lateRefundPercentage;
        $refundEligible = $canCancel && $refundPercentage > 0;

        return [
            'can_cancel' => $canCancel,
            'refund_eligible' => $refundEligible,
            'refund_percentage' => $refundEligible ? $refundPercentage : 0,
            'cutoff_hours' => $cutoffHours,
            'full_refund_percentage' => $fullRefundPercentage,
            'late_refund_percentage' => $lateRefundPercentage,
            'starts_at' => $startsAt,
            'message' => !$canCancel
                ? 'Không thể hủy sau khi khung giờ đã bắt đầu.'
                : ($fullRefundEligible
                    ? "Nếu hủy trước {$cutoffHours} giờ, khoản đã thanh toán sẽ được hoàn {$fullRefundPercentage}%."
                    : ($lateRefundPercentage > 0
                        ? "Có thể hủy, nhưng do hủy trong vòng {$cutoffHours} giờ trước giờ bắt đầu nên chỉ được hoàn {$lateRefundPercentage}%."
                        : "Có thể hủy, nhưng do hủy trong vòng {$cutoffHours} giờ trước giờ bắt đầu nên không được hoàn tiền.")),
        ];
    }

    /**
     * Cancel booking, release time slot, and record status history.
     */
    public function cancelBooking(Booking $booking, User $user, string $reason): array
    {
        return DB::transaction(function () use ($booking, $user, $reason) {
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

            $policy = $this->cancellationPolicy($booking);
            if (!$policy['can_cancel']) {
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

                if (!$policy['refund_eligible']) {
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
            $this->releaseServiceInventory($booking);

            $historyReason = $reason.($refundTotal > 0
                ? ' | Đủ điều kiện hoàn '.number_format($refundTotal, 2, '.', '').' theo chính sách.'
                : ' | Không hoàn tiền theo chính sách.');
            $booking->statusHistories()->create([
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'changed_by_user_id' => $user->id,
                'reason' => $historyReason,
            ]);

            $message = 'Đã hủy đơn đặt sân. Khung giờ đã được giải phóng.';
            if ($refundTotal > 0) {
                $message .= ' Yêu cầu hoàn '.number_format($refundTotal, 0, ',', '.').' đ đã được tạo và đang chờ admin xử lý.';
            } elseif (!$policy['refund_eligible']) {
                $message .= ' Theo chính sách, đơn hủy trong vòng '.$policy['cutoff_hours'].' giờ trước giờ bắt đầu không được hoàn tiền.';
            } else {
                $message .= ' Đơn chưa phát sinh khoản thanh toán thành công nên không có khoản hoàn tiền.';
            }

            return [
                'success' => true,
                'message' => $message,
                'refund_amount' => $refundTotal,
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

            $refundPercentage = min(100, max(0, (float) config('booking.cancellation.refund_percentage', 100)));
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

            $oldStatus = $booking->status;
            $booking->update(['status' => 'cancelled']);
            $this->releaseServiceInventory($booking);
            $booking->statusHistories()->create([
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'changed_by_user_id' => $user->id,
                'reason' => $reason.' | Hủy do sân ngưng hoạt động theo kế hoạch. '.($refundTotal > 0
                    ? 'Đã tạo yêu cầu hoàn tiền.'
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
