<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $attributes = ['is_active' => true];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'avatar',
        'is_active',
        'locked_until',
        'lock_reason',
        'unlock_reason',
        'google_id',
        'zalo_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'locked_until' => 'datetime',
        ];
    }

    public function refreshLockIfExpired(): void
    {
        if (! $this->is_active && $this->locked_until?->lte(now())) {
            $this->forceFill([
                'is_active' => true,
                'locked_until' => null,
                'lock_reason' => null,
                'unlock_reason' => 'Tự động mở khóa khi hết thời hạn.',
            ])->save();
        }
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAreaAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot('venue_id')
            ->withTimestamps();
    }

    public function managedVenueIds(): array
    {
        if ($this->role === 'staff') {
            $venueId = $this->staffProfile?->venue_id;

            return $venueId ? [(int) $venueId] : [];
        }

        if (! in_array($this->role, ['admin', 'owner'], true)) {
            return [];
        }

        return DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $this->id)
            ->where('roles.name', $this->role)
            ->whereNotNull('role_user.venue_id')
            ->pluck('role_user.venue_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function canManageVenue(int $venueId): bool
    {
        return $this->isSuperAdmin() || in_array($venueId, $this->managedVenueIds(), true);
    }

    public function visibleNotifications()
    {
        $notifications = $this->notifications();
        if ($this->isAreaAdmin()) {
            $notifications->whereIn('data->venue_id', $this->managedVenueIds());
        }

        return $notifications;
    }

    /**
     * QTV sân/QTV tổng có mọi quyền ở quầy; nhân viên chỉ có quyền theo vị trí.
     */
    public function hasStaffPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->role === 'staff' && (bool) $this->staffProfile?->allows($permission);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function customerNotes(): HasMany
    {
        return $this->hasMany(CustomerNote::class);
    }

    public function isClient(): bool
    {
        return in_array($this->role, ['client', 'customer']);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function matchPosts(): HasMany
    {
        return $this->hasMany(MatchPost::class);
    }

    public function matchParticipants(): HasMany
    {
        return $this->hasMany(MatchParticipant::class);
    }

    public function favoriteVenues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class, 'favorite_venues')->withTimestamps();
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(WalletAccount::class);
    }

    public function savedVouchers(): BelongsToMany
    {
        return $this->belongsToMany(Voucher::class, 'user_vouchers')
            ->withPivot('saved_at')
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(UserMembership::class);
    }

    public function recurringContracts(): HasMany
    {
        return $this->hasMany(RecurringContract::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function venueComplaints(): HasMany
    {
        return $this->hasMany(VenueComplaint::class);
    }

    public function complaintRecipients(): HasMany
    {
        return $this->hasMany(VenueComplaintRecipient::class);
    }
}
