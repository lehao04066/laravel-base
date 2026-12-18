<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function read(string $key, int|float|string $default): int|float|string
    {
        $value = static::query()->where('key', $key)->value('value');
        if ($value === null) {
            return $default;
        }

        return match (true) {
            is_int($default) => (int) $value,
            is_float($default) => (float) $value,
            default => (string) $value,
        };
    }
}
