<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffProfile extends Model
{
    /**
     * Quyền của từng vị trí nhân viên tại quầy.
     */
    public const PERMISSIONS = [
        'receptionist' => ['check_in', 'walk_in', 'payment'],
    ];

    public const POSITIONS = [
        'receptionist' => 'Lễ tân & Thu ngân',
    ];

    private const POSITION_ALIASES = [
        'receptionist' => 'receptionist',
        'cashier' => 'receptionist',
        'Thu ngân' => 'receptionist',
        'Lễ tân' => 'receptionist',
        'Lễ tân & Điều phối sân' => 'receptionist',
    ];

    protected $fillable = ['user_id', 'venue_id', 'employee_code', 'position', 'hire_date'];

    protected $casts = ['hire_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function allows(string $permission): bool
    {
        $position = $this->normalizedPosition();
        $role = Role::query()->where('name', $position)->first();
        $permissions = $role?->permissions;

        return in_array($permission, is_array($permissions) ? $permissions : (self::PERMISSIONS[$position] ?? []), true);
    }

    public function normalizedPosition(): string
    {
        return self::POSITION_ALIASES[$this->position] ?? (array_key_exists($this->position, self::POSITIONS)
            ? $this->position
            : 'receptionist');
    }
}
