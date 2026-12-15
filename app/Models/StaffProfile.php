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
        return in_array($permission, self::PERMISSIONS[$this->position] ?? [], true);
    }
}
