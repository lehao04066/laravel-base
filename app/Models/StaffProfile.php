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
        'receptionist' => ['check_in', 'walk_in'],
        'cashier' => ['payment'],
    ];

    public const POSITIONS = [
        'receptionist' => 'Lễ tân',
        'cashier' => 'Thu ngân',
    ];

    private const POSITION_ALIASES = [
        'Lễ tân & Điều phối sân' => 'receptionist',
        'Lễ tân' => 'receptionist',
        'Thu ngân' => 'cashier',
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
        $position = self::POSITION_ALIASES[$this->position] ?? $this->position;
        $role = Role::query()->where('name', $position)->first();
        $permissions = $role?->permissions;

        return in_array($permission, is_array($permissions) ? $permissions : (self::PERMISSIONS[$position] ?? []), true);
    }
}
