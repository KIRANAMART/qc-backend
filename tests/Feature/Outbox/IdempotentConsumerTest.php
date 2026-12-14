<?php

declare(strict_types=1);

use App\Support\Outbox\Consuming\IdempotentConsumer;
use App\Support\Outbox\Consuming\InboundMessage;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function inbound(string $id = '0193d1a0-0000-7000-8000-000000000001'): InboundMessage
{
    return InboundMessage::fromJson((string) json_encode([
        'id' => $id,
        'type' => 'testing.something_happened.v1',
        'occurred_at' => '2026-12-13T10:00:00.000000Z',
        'payload' => ['order_id' => 42],
    ]));
}

function countingConsumer(bool $fail = false, string $name = 'orders.test-consumer'): IdempotentConsumer
{
    return new class($fail, $name) extends IdempotentConsumer
    {
        public int $calls = 0;

        public function __construct(public bool $fail, private readonly string $name) {}

        protected function consumerName(): string
        {
            return $this->name;
        }

        protected function process(InboundMessage $message): void
        {
            if ($this->fail) {
                throw new RuntimeException('handler failed');
            }

            $this->calls++;
        }
    };
}

it('handles the same message only once', function (): void {
    $consumer = countingConsumer();

    expect($consumer->consume(inbound()))->toBeTrue()
        ->and($consumer->consume(inbound()))->toBeFalse()
        ->and($consumer->calls)->toBe(1);
});

it('lets the message be retried when the handler fails', function (): void {
    $consumer = countingConsumer(fail: true);

    expect(fn () => $consumer->consume(inbound()))->toThrow(RuntimeException::class);

    $consumer->fail = false;

    expect($consumer->consume(inbound()))->toBeTrue()
        ->and($consumer->calls)->toBe(1);
});

it('tracks duplicates per consumer and per message', function (): void {
    $first = countingConsumer(name: 'orders.first');
    $second = countingConsumer(name: 'notifications.second');

    $first->consume(inbound());

    expect($second->consume(inbound()))->toBeTrue()
        ->and($first->consume(inbound('0193d1a0-0000-7000-8000-000000000002')))->toBeTrue()
        ->and($first->calls)->toBe(2);
});

it('reads the envelope written by the outbox', function (): void {
    $message = new OutboxMessage([
        'type' => 'orders.order_placed.v1',
        'payload' => ['order_id' => 7],
        'occurred_at' => now(),
    ]);
    $message->id = '0193d1a0-0000-7000-8000-000000000003';

    $inbound = InboundMessage::fromJson($message->toEnvelope());

    expect($inbound->id)->toBe($message->id)
        ->and($inbound->type)->toBe('orders.order_placed.v1')
        ->and($inbound->payload)->toBe(['order_id' => 7]);
});

it('rejects a body that is not an outbox envelope', function (): void {
    InboundMessage::fromJson('{"hello":"world"}');
})->throws(InvalidArgumentException::class);
