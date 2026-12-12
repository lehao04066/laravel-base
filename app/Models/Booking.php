<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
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
        'created_by_staff_id',
        'parent_booking_id',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'deposit_percentage' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
    ];

    public function scopeReservesCourt(Builder $query): Builder
    {
        $holdCutoff = now()->subMinutes((int) config('booking.payment_hold_minutes', 3));

        return $query->where(function (Builder $activeBookings) use ($holdCutoff): void {
            $activeBookings->whereIn('status', ['confirmed', 'checked_in'])
                ->orWhere(function (Builder $pendingPayment) use ($holdCutoff): void {
                    $pendingPayment->where('status', 'pending_payment')
                        ->where('created_at', '>', $holdCutoff);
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
