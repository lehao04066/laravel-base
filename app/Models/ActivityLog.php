<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'actor_user_id', 'venue_id', 'action', 'subject_type', 'subject_id',
        'description', 'before_data', 'after_data', 'ip_address',
    ];

    protected $casts = [
        'before_data' => 'array',
        'after_data' => 'array',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id')->withTrashed();
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class)->withTrashed();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public static function record(
        ?User $actor,
        ?int $venueId,
        string $action,
        ?Model $subject,
        string $description,
        ?array $before = null,
        ?array $after = null
    ): self {
        return self::create([
            'actor_user_id' => $actor?->id,
            'venue_id' => $venueId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'before_data' => $before,
            'after_data' => $after,
            'ip_address' => request()?->ip(),
        ]);
    }
}
