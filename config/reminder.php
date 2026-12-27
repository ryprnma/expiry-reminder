<?php

return [

    // Time of the daily run (24-hour HH:MM), in the application timezone.
    'daily_at' => env('REMINDER_DAILY_AT', '08:00'),

    // Seconds to wait for a host before giving up.
    'ssl_timeout' => max(1, (int) env('SSL_CHECK_TIMEOUT', 10)),

    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'timeout' => 10,
    ],

];
