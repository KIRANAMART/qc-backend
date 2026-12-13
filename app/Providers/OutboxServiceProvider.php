<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Outbox\Publishing\LogMessagePublisher;
use App\Support\Outbox\Publishing\MessagePublisher;
use App\Support\Outbox\Publishing\SqsMessagePublisher;
use Aws\Sqs\SqsClient;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

/** Picks the outbox publisher from config('outbox.driver'). */
final class OutboxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MessagePublisher::class, function (Application $app): MessagePublisher {
            $driver = (string) config('outbox.driver');

            return match ($driver) {
                'sqs' => new SqsMessagePublisher($app->make(SqsClient::class), (string) config('outbox.sqs.queue_url')),
                'log' => new LogMessagePublisher($app->make(LoggerInterface::class)),
                default => throw new InvalidArgumentException("Unknown OUTBOX_DRIVER [{$driver}]. Use sqs or log."),
            };
        });

        $this->app->singleton(SqsClient::class, function (): SqsClient {
            /** @var array{region: string, key: ?string, secret: ?string, endpoint: ?string} $sqs */
            $sqs = config('outbox.sqs');

            $options = ['version' => '2012-11-05', 'region' => $sqs['region']];

            if (filled($sqs['key']) && filled($sqs['secret'])) {
                $options['credentials'] = ['key' => $sqs['key'], 'secret' => $sqs['secret']];
            }

            if (filled($sqs['endpoint'])) {
                $options['endpoint'] = $sqs['endpoint'];
            }

            return new SqsClient($options);
        });
    }
}
