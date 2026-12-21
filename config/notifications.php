<?php

declare(strict_types=1);

/*
 * Notifications module. SMS goes through the SmsSender contract (KAN-162).
 * Driver "log" writes the message to the log (dev, tests); a real provider comes with ENG-2 (KAN-65).
 */
return [

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'log_channel' => env('SMS_LOG_CHANNEL'),
    ],

];
