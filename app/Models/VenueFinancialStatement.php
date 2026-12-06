<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VenueFinancialStatement extends Model
{
    protected $fillable = [
        'venue_id', 'period_start', 'period_end', 'gross_collected', 'refunds_processed',
        'fee_rate', 'platform_fee', 'owner_net', 'payment_count', 'refund_count',
        'status', 'created_by_user_id',
    ];

    protected $casts = [
        'period_start' => 'date', 'period_end' => 'date',
        'gross_collected' => 'decimal:2', 'refunds_processed' => 'decimal:2',
        'fee_rate' => 'decimal:2', 'platform_fee' => 'decimal:2', 'owner_net' => 'decimal:2',
    ];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function withdrawal(): HasOne
    {
        return $this->hasOne(VenueWithdrawal::class);
    }
}
