<?php

return [
    'deposit_percentage' => (float) env('BOOKING_DEPOSIT_PERCENT', 30),
    'reminder_minutes' => (int) env('BOOKING_REMINDER_MINUTES', 60),
    'payment_hold_minutes' => (int) env('BOOKING_PAYMENT_HOLD_MINUTES', 3),

    // Giảm tự động trên tiền sân cho mỗi buổi thuộc lịch đặt định kỳ.
    'recurring_discount_percentage' => (float) env('BOOKING_RECURRING_DISCOUNT_PERCENT', 5),
    'recurring_payment_window_days' => (int) env('BOOKING_RECURRING_PAYMENT_WINDOW_DAYS', 7),

    // Số giờ liên tiếp tối đa trên một sân trong một lần đặt.
    'max_duration_hours' => (float) env('BOOKING_MAX_DURATION_HOURS', 4),

    // Số phút trước giờ kết thúc để cảnh báo QTV sân trên lưới lịch
    'end_warning_minutes' => (int) env('BOOKING_END_WARNING_MINUTES', 10),

    'cancellation' => [
        'cutoff_hours' => (int) env('BOOKING_CANCEL_CUTOFF_HOURS', 24),
        'refund_percentage' => (float) env('BOOKING_REFUND_PERCENT', 100),
    ],
];
