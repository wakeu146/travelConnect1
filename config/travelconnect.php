<?php

return [
    'currency' => 'XAF',
    'booking_pending_expiry_minutes' => env('BOOKING_PENDING_EXPIRY_MINUTES', 180),
    'booking_reference_prefix' => env('BOOKING_REFERENCE_PREFIX', 'TC'),
];
