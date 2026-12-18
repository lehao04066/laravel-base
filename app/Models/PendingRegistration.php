<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PendingRegistration extends Model
{
    protected $fillable = [
        'destination', 'channel', 'name', 'email', 'phone', 'password_hash',
        'otp_hash', 'attempts', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
