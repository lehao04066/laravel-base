<?php

return [
    'deposit_percentage' => (float) env('BOOKING_DEPOSIT_PERCENT', 30),

    'cancellation' => [
        'cutoff_hours' => (int) env('BOOKING_CANCEL_CUTOFF_HOURS', 24),
        'refund_percentage' => (float) env('BOOKING_REFUND_PERCENT', 100),
    ],
];
