<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    protected $fillable = [
        'booking_id',
        'court_id',
        'check_in_time',
        'check_out_time',
        'method',
        'verified_by_staff_id',
        'gate_id',
    ];

    protected $casts = [
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function verifiedByStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_staff_id');
    }
}
