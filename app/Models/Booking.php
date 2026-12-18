<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_code',
        'user_id',
        'customer_name',
        'customer_phone',
        'venue_id',
        'booking_date',
        'total_amount',
        'discount_amount',
        'final_amount',
        'deposit_percentage',
        'deposit_amount',
        'status',
        'payment_status',
        'payment_method',
        'check_in_token',
        'notes',
        'admin_note',
        'created_by_staff_id',
        'parent_booking_id',
        'recurring_contract_id',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'confirmation_sms_sent_at' => 'datetime',
        'reminded_sms_for_start' => 'datetime',
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'deposit_percentage' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $booking) {
            if ($booking->isDirty('status')) {
                $booking->confirmation_email_pending = $booking->status === 'confirmed' && $booking->user_id !== null;
            }
        });
    }

    public function scopeReservesCourt(Builder $query): Builder
    {
        $holdCutoff = now()->subMinutes((int) config('booking.payment_hold_minutes', 3));

        return $query->where(function (Builder $activeBookings) use ($holdCutoff): void {
            $activeBookings->whereIn('status', ['confirmed', 'checked_in'])
                ->orWhere(function (Builder $pendingPayment) use ($holdCutoff): void {
                    $pendingPayment->where('status', 'pending_payment')
                        ->where('bookings.created_at', '>', $holdCutoff);
                });
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_staff_id')->withTrashed();
    }

    public function services(): HasMany
    {
        return $this->hasMany(BookingServiceItem::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function parentBooking(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_booking_id');
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_booking_id');
    }

    public function recurringContract(): BelongsTo
    {
        return $this->belongsTo(RecurringContract::class);
    }

    /**
     * Tổng tiền đã thu thành công của đơn.
     */
    public function paidAmount(): float
    {
        return (float) $this->paymentTransactions()->where('status', 'succeeded')->sum('amount');
    }

    /**
     * Số tiền khách còn nợ của đơn.
     */
    public function outstandingAmount(): float
    {
        return max(0, (float) $this->final_amount - $this->paidAmount());
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
