<?php

declare(strict_types=1);

namespace App\Support\Outbox\Publishing;

use App\Support\Outbox\OutboxMessage;
use Psr\Log\LoggerInterface;

/** Local development without AWS: writes the message to the log instead of SQS. */
final class LogMessagePublisher implements MessagePublisher
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public function publish(OutboxMessage $message): void
    {
        $this->logger->info('outbox.published', ['id' => $message->id, 'type' => $message->type, 'body' => $message->toEnvelope()]);
    }
}
