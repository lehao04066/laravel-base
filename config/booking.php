<?php

return [
    'deposit_percentage' => (float) env('BOOKING_DEPOSIT_PERCENT', 30),
    'payment_hold_minutes' => 3,

    // Số giờ liên tiếp tối đa trên một sân trong một lần đặt.
    'max_duration_hours' => (float) env('BOOKING_MAX_DURATION_HOURS', 4),

    // Số phút trước giờ kết thúc để cảnh báo QTV sân trên lưới lịch
    'end_warning_minutes' => (int) env('BOOKING_END_WARNING_MINUTES', 10),

    'cancellation' => [
        'cutoff_hours' => (int) env('BOOKING_CANCEL_CUTOFF_HOURS', 24),
        // Hủy trước mốc trên được hoàn theo refund_percentage; hủy sau mốc
        // có thể hoàn một phần hoặc 0% tùy chính sách của hệ thống.
        'late_refund_percentage' => (float) env('BOOKING_LATE_REFUND_PERCENT', 0),
        'refund_percentage' => (float) env('BOOKING_REFUND_PERCENT', 100),
    ],
];
