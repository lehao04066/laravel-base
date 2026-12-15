<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Notification;

/**
 * Thông báo trong hệ thống (kênh database) về một thay đổi của đơn đặt sân.
 */
class BookingActivity extends Notification
{
    public function __construct(
        private readonly Booking $booking,
        private readonly string $event,
        private readonly string $message
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'booking_id' => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'venue_id' => $this->booking->venue_id,
            'message' => $this->message,
        ];
    }
}
