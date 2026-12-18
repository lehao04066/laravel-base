<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NotificationTemplate extends Model
{
    protected $fillable = ['name', 'subject', 'greeting', 'body', 'action_label', 'sms_body'];

    public static function render(string $key, array $variables): array
    {
        $template = static::query()->where('key', $key)->firstOrFail();
        $replace = [];
        foreach ($variables as $name => $value) {
            $replace['{'.$name.'}'] = (string) $value;
        }

        return [
            'subject' => Str::replace(array_keys($replace), array_values($replace), $template->subject),
            'greeting' => Str::replace(array_keys($replace), array_values($replace), $template->greeting),
            'body' => Str::replace(array_keys($replace), array_values($replace), $template->body),
            'action_label' => $template->action_label,
            'sms_body' => Str::replace(array_keys($replace), array_values($replace), (string) $template->sms_body),
        ];
    }
}
