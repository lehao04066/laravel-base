<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class BookingNotifier
{
    public function confirmed(Booking $booking): void
    {
        if (! $booking->user_id) {
            return;
        }

        $venueName = $booking->venue?->name ?? 'GoSport';

        $this->toCustomer(
            $booking,
            'booking_confirmed',
            "Đơn {$booking->booking_code} tại {$venueName} ngày {$booking->booking_date->format('d/m/Y')} đã được xác nhận."
        );
    }

    /**
     * Báo cho khách hàng của đơn (đơn khách vãng lai không có tài khoản thì bỏ qua).
     */
    public function toCustomer(Booking $booking, string $event, string $message): void
    {
        $booking->user?->notify(new BookingActivity($booking, $event, $message));
    }

    /**
     * Báo cho tất cả QTV sân đang quản lý cụm sân của đơn.
     */
    public function toVenueAdmins(Booking $booking, string $event, string $message): void
    {
        $adminIds = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.name', 'admin')
            ->where('role_user.venue_id', $booking->venue_id)
            ->pluck('role_user.user_id');

        $admins = User::whereIn('id', $adminIds)->where('role', 'admin')->get();

        Notification::send($admins, new BookingActivity($booking, $event, $message));
    }
}
