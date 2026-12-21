<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Infrastructure\Sms;

use App\Modules\Notifications\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/** SMS driver "log": writes the SMS to the log instead of sending it. Dev and tests only. */
final class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::channel(config('notifications.sms.log_channel'))->info('SMS (log driver)', [
            'to' => $phone,
            'message' => $message,
        ]);
    }
}
