<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueCancellationPolicy extends Model
{
    protected $fillable = [
        'venue_id',
        'min_hours_before_start',
        'refund_percentage',
    ];

    protected $casts = [
        'min_hours_before_start' => 'integer',
        'refund_percentage' => 'decimal:2',
    ];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }
}
