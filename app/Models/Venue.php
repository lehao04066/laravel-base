<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\SoftDeletes;

class Venue extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'address',
        'district',
        'city',
        'latitude',
        'longitude',
        'phone',
        'email',
        'featured_image',
        'gallery',
        'description',
        'house_rules',
        'opening_time',
        'closing_time',
        'slot_duration_minutes',
        'minimum_booking_minutes',
        'maximum_advance_days',
        'cancellation_cutoff_hours',
        'cancellation_refund_percentage',
        'is_active',
        'approval_status',
        'pending_changes',
        'rating_avg',
        'reviews_count',
    ];

    protected $attributes = [
        'approval_status' => 'approved',
    ];

    protected $casts = [
        'gallery' => 'array',
        'slot_duration_minutes' => 'integer',
        'minimum_booking_minutes' => 'integer',
        'maximum_advance_days' => 'integer',
        'cancellation_cutoff_hours' => 'integer',
        'cancellation_refund_percentage' => 'decimal:2',
        'is_active' => 'boolean',
        'pending_changes' => 'array',
        'rating_avg' => 'decimal:2',
    ];

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->whereIn($query->getModel()->qualifyColumn('id'), $user->managedVenueIds());
    }

    /**
     * Cụm sân khách hàng được nhìn thấy: đang hoạt động và đã được QTV tổng duyệt.
     */
    public function scopeVisibleToCustomers(Builder $query): Builder
    {
        $query->where('is_active', true);

        // Older local databases may not have received the approval migration yet.
        // Before that column existed, active venues were the published venues.
        if (Schema::connection($query->getModel()->getConnectionName())
            ->hasColumn($query->getModel()->getTable(), 'approval_status')) {
            $query->where('approval_status', 'approved');
        }

        return $query;
    }

    public function isVisibleToCustomers(): bool
    {
        return $this->is_active && $this->approval_status === 'approved';
    }

    public function getFeaturedImageAttribute($value): ?string
    {
        if (! $value) {
            return null;
        }

        $path = parse_url($value, PHP_URL_PATH);
        $host = parse_url($value, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $isLocalStorageUrl = is_string($path)
            && str_starts_with($path, '/storage/')
            && ($host === null || $host === $appHost || in_array($host, ['localhost', '127.0.0.1'], true));

        return $isLocalStorageUrl
            ? rtrim(request()->getBaseUrl(), '/').$path
            : $value;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class);
    }

    public function pricingRules(): HasMany
    {
        return $this->hasMany(CourtPricingRule::class);
    }

    public function cancellationPolicies(): HasMany
    {
        return $this->hasMany(VenueCancellationPolicy::class)
            ->orderByDesc('min_hours_before_start');
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(VenueHoliday::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'venue_amenities')->withTimestamps();
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(VenueComplaint::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorite_venues')->withTimestamps();
    }
}
