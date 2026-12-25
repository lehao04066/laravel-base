<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VenueComplaint extends Model
{
    protected $fillable = [
        'user_id',
        'venue_id',
        'booking_id',
        'category',
        'subject',
        'message',
        'status',
        'response',
        'responded_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(VenueComplaintRecipient::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(VenueComplaintHistory::class)->with('actor')->latest();
    }
}
