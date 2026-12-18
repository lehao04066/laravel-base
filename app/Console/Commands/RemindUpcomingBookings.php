<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Notifications\BookingConfirmation;
use App\Notifications\BookingReminder;
use App\Services\TwilioSmsService;
use App\Support\CourtTime;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class RemindUpcomingBookings extends Command
{
    protected $signature = 'bookings:remind-upcoming';

    protected $description = 'Gửi email/SMS cho khách có đơn đã xác nhận sắp đến giờ chơi';

    public function handle(TwilioSmsService $sms): int
    {
        $until = now()->addMinutes(max(1, (int) config('booking.reminder_minutes')));
        $failed = false;
        Booking::where('status', 'confirmed')->whereNotNull('user_id')
            ->whereHas('user', function ($user): void {
                $user->whereNotNull('email');
                if (config('services.twilio.enabled')) {
                    $user->orWhereNotNull('phone');
                }
            })
            ->where(function ($query) use ($until) {
                $query->where('confirmation_email_pending', true)->orWhere(function ($upcoming) use ($until) {
                    $upcoming->whereDate('booking_date', '>=', today()->subDay())->whereDate('booking_date', '<=', $until);
                });
                if (config('services.twilio.enabled')) {
                    $query->orWhere(function ($pendingSms) {
                        $pendingSms->whereNull('confirmation_sms_sent_at')
                            ->whereHas('user', fn ($user) => $user->whereNotNull('phone'));
                    });
                }
            })
            ->select('id')->chunkById(100, function ($rows) use ($until, $sms, &$failed) {
                foreach ($rows as $row) {
                    try {
                        DB::transaction(function () use ($row, $until, $sms, &$failed) {
                            $booking = Booking::with('user', 'venue')->lockForUpdate()->find($row->id);
                            if ($booking?->status !== 'confirmed' || ! $booking->user) {
                                return;
                            }
                            $hasMailChannel = filled($booking->user->email);
                            $hasSmsChannel = config('services.twilio.enabled') && filled($booking->user->phone);
                            if (! $hasMailChannel && ! $hasSmsChannel) {
                                return;
                            }
                            $time = $booking->items()->min('start_time');
                            if (! $time) {
                                return;
                            }
                            $start = CourtTime::at($booking->booking_date->toDateString(), (string) $time);
                            $hasMailChannel = filled($booking->user->email);
                            $hasSmsChannel = config('services.twilio.enabled') && filled($booking->user->phone);
                            if (! $hasMailChannel && ! $hasSmsChannel) {
                                return;
                            }

                            if ($booking->confirmation_email_pending) {
                                if ($hasMailChannel) {
                                    $booking->user->notify(new BookingConfirmation($booking, $start->format('H:i d/m/Y')));
                                    $booking->forceFill(['confirmation_email_pending' => false])->save();
                                }
                                if ($hasSmsChannel && ! $booking->confirmation_sms_sent_at) {
                                    $confirmation = new BookingConfirmation($booking, $start->format('H:i d/m/Y'));
                                    try {
                                        if ($sms->send((string) $booking->user->phone, $confirmation->toSms($booking->user), $confirmation->reference())) {
                                            $booking->forceFill([
                                                'confirmation_sms_sent_at' => now(),
                                                'confirmation_email_pending' => false,
                                            ])->save();
                                        } else {
                                            $failed = true;
                                        }
                                    } catch (Throwable $error) {
                                        report($error);
                                        $failed = true;
                                    }
                                } elseif (! $hasMailChannel && ! $hasSmsChannel) {
                                    return;
                                }
                            }
                            if ($start->lte(now()) || $start->gt($until)) {
                                return;
                            }
                            $reminder = new BookingReminder($booking, $start->format('H:i d/m/Y'));
                            if ($hasMailChannel && $booking->reminded_for_start !== $start->toDateTimeString()) {
                                $booking->user->notify($reminder);
                                $booking->forceFill(['reminded_for_start' => $start->toDateTimeString()])->save();
                            }
                            if ($hasSmsChannel && (! $booking->reminded_sms_for_start || $booking->reminded_sms_for_start->toDateTimeString() !== $start->toDateTimeString())) {
                                try {
                                    if ($sms->send((string) $booking->user->phone, $reminder->toSms($booking->user), $reminder->reference())) {
                                        $booking->forceFill([
                                            'reminded_sms_for_start' => $start->toDateTimeString(),
                                            'reminded_for_start' => $start->toDateTimeString(),
                                        ])->save();
                                    } else {
                                        $failed = true;
                                    }
                                } catch (Throwable $error) {
                                    report($error);
                                    $failed = true;
                                }
                            }
                        });
                    } catch (Throwable $error) {
                        report($error);
                        $failed = true;
                    }
                }
            });

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
