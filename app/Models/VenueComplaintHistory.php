<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueComplaintHistory extends Model
{
    protected $fillable = [
        'venue_complaint_id', 'actor_user_id', 'from_status', 'to_status', 'response',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(VenueComplaint::class, 'venue_complaint_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id')->withTrashed();
    }
}
