<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueOperationPlan extends Model
{
    protected $fillable = [
        'venue_id',
        'court_id',
        'action',
        'effective_at',
        'restore_at',
        'reason',
        'cancel_bookings',
        'status',
        'created_by_user_id',
        'affected_booking_count',
        'executed_at',
    ];

    protected $casts = [
        'effective_at' => 'datetime',
        'restore_at' => 'datetime',
        'executed_at' => 'datetime',
        'cancel_bookings' => 'boolean',
    ];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
