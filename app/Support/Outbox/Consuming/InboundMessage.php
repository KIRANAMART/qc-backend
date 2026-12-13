<?php

declare(strict_types=1);

namespace App\Support\Outbox\Consuming;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** A message received from the queue, in the envelope written by OutboxMessage::toEnvelope(). */
final readonly class InboundMessage
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        public string $id,
        public string $type,
        public array $payload,
        public CarbonImmutable $occurredAt,
    ) {}

    public static function fromJson(string $body): self
    {
        $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($data) || ! is_string($data['id'] ?? null) || ! is_string($data['type'] ?? null)
            || ! is_array($data['payload'] ?? null) || ! is_string($data['occurred_at'] ?? null)) {
            throw new InvalidArgumentException('Not an outbox message envelope.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $data['payload'];

        return new self($data['id'], $data['type'], $payload, CarbonImmutable::parse($data['occurred_at']));
    }
}
