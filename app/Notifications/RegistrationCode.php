<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationCode extends Notification
{
    public function __construct(public readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Xác thực đăng ký GoSport')
            ->line('Mã xác thực của bạn là '.$this->code.'.')
            ->line('Mã có hiệu lực trong 10 phút.');
    }
}
