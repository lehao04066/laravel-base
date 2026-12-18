<?php

return [
    // Preserve the existing 5% settlement fee unless an operator configures another rate.
    'fee_rate_percent' => (float) env('PLATFORM_FEE_RATE_PERCENT', 5),
];
