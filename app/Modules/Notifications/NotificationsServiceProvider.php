<?php

declare(strict_types=1);

namespace App\Modules\Notifications;

use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Notifications\Infrastructure\Sms\LogSmsSender;
use App\Support\Modules\ModuleServiceProvider;
use InvalidArgumentException;

final class NotificationsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsSender::class, function (): SmsSender {
            $driver = (string) config('notifications.sms.driver');

            return match ($driver) {
                'log' => new LogSmsSender,
                default => throw new InvalidArgumentException("Unknown SMS driver [{$driver}] (config notifications.sms.driver)."),
            };
        });
    }

    protected function moduleName(): string
    {
        return 'Notifications';
    }
}
