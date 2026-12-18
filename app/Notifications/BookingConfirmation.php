<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\NotificationTemplate;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmation extends Notification
{
    public function __construct(public Booking $booking, public string $startTime) {}

    public function via(object $notifiable): array
    {
        return filled($notifiable->email ?? null) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $template = NotificationTemplate::render('booking_confirmation', [
            'customer' => $notifiable->name,
            'booking_code' => $this->booking->booking_code,
            'start_time' => $this->startTime,
            'venue' => $this->booking->venue->name,
        ]);

        return (new MailMessage)
            ->subject($template['subject'])
            ->greeting($template['greeting'])
            ->line($template['body'])
            ->action($template['action_label'], route('my-bookings.show', $this->booking->booking_code));
    }

    public function toSms(object $notifiable): string
    {
        return NotificationTemplate::render('booking_confirmation', [
            'customer' => $notifiable->name,
            'booking_code' => $this->booking->booking_code,
            'start_time' => $this->startTime,
            'venue' => $this->booking->venue->name,
        ])['sms_body'];
    }

    public function reference(): string
    {
        return 'booking-confirmation:'.$this->booking->id;
    }
}
