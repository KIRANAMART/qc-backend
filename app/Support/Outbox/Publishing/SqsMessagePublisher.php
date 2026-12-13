<?php

declare(strict_types=1);

namespace App\Support\Outbox\Publishing;

use App\Support\Outbox\OutboxMessage;
use Aws\Sqs\SqsClient;

/**
 * Publishes to Amazon SQS. With a FIFO queue (URL ends in ".fifo") the outbox id is the
 * deduplication id, so SQS drops a repeated send of the same row (5 minute window).
 */
final class SqsMessagePublisher implements MessagePublisher
{
    public function __construct(
        private readonly SqsClient $client,
        private readonly string $queueUrl,
    ) {}

    public function publish(OutboxMessage $message): void
    {
        $params = [
            'QueueUrl' => $this->queueUrl,
            'MessageBody' => $message->toEnvelope(),
            'MessageAttributes' => [
                'type' => ['DataType' => 'String', 'StringValue' => $message->type],
                'message_id' => ['DataType' => 'String', 'StringValue' => $message->id],
            ],
        ];

        if (str_ends_with($this->queueUrl, '.fifo')) {
            // One group per event type keeps events of a type in order without blocking other types.
            $params['MessageGroupId'] = $message->type;
            $params['MessageDeduplicationId'] = $message->id;
        }

        $this->client->sendMessage($params);
    }
}
