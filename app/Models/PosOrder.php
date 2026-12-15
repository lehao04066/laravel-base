<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosOrder extends Model
{
    protected $fillable = [
        'order_code', 'venue_id', 'staff_id', 'customer_id', 'customer_name',
        'customer_phone', 'total_amount', 'payment_method', 'status',
    ];

    protected $casts = ['total_amount' => 'decimal:2'];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosOrderItem::class);
    }
}
