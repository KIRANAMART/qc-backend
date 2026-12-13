<?php

declare(strict_types=1);

use App\Support\Outbox\DispatchOutboxJob;
use App\Support\Outbox\DispatchOutboxMessages;
use App\Support\Outbox\OutboxEvent;
use App\Support\Outbox\OutboxMessage;
use App\Support\Outbox\Publishing\MessagePublisher;
use App\Support\Outbox\Publishing\SqsMessagePublisher;
use App\Support\Outbox\RecordOutboxEvent;
use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Aws\Sqs\Exception\SqsException;
use Aws\Sqs\SqsClient;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

const QUEUE_URL = 'https://sqs.ap-south-1.amazonaws.com/000000000000/qc-events.fifo';

function testEvent(): OutboxEvent
{
    return new class implements OutboxEvent
    {
        public function type(): string
        {
            return 'testing.something_happened.v1';
        }

        public function payload(): array
        {
            return ['order_id' => 42, 'total_paise' => 12_345];
        }
    };
}

/**
 * Real SqsClient whose HTTP layer is replaced by a MockHandler that records every SendMessage.
 *
 * @param  list<Result|Throwable>  $responses
 * @return ArrayObject<int, array<string, mixed>>
 */
function fakeSqs(array $responses = [], string $queueUrl = QUEUE_URL): ArrayObject
{
    $sent = new ArrayObject;
    $mock = new MockHandler;

    foreach ($responses ?: array_fill(0, 10, null) as $response) {
        $mock->append(function (CommandInterface $command) use ($sent, $response): Result {
            if ($response instanceof Throwable) {
                throw $response;
            }

            $sent[] = $command->toArray();

            return $response ?? new Result(['MessageId' => (string) Str::uuid()]);
        });
    }

    $client = new SqsClient([
        'version' => '2012-11-05',
        'region' => 'ap-south-1',
        'credentials' => ['key' => 'test', 'secret' => 'test'],
        'handler' => $mock,
    ]);

    app()->instance(MessagePublisher::class, new SqsMessagePublisher($client, $queueUrl));

    return $sent;
}

it('sends an event saved in a DB transaction to SQS exactly once', function (): void {
    $sent = fakeSqs();

    $message = DB::transaction(fn (): OutboxMessage => app(RecordOutboxEvent::class)->handle(testEvent()));

    // The dispatcher runs every 10 seconds; later runs must not send the row again.
    expect(app(DispatchOutboxMessages::class)->handle())->toBe(1)
        ->and(app(DispatchOutboxMessages::class)->handle())->toBe(0);
    (new DispatchOutboxJob)->handle(app(DispatchOutboxMessages::class));

    expect($sent)->toHaveCount(1);
    expect($sent[0]['QueueUrl'])->toBe(QUEUE_URL)
        ->and($sent[0]['MessageDeduplicationId'])->toBe($message->id)
        ->and($sent[0]['MessageGroupId'])->toBe('testing.something_happened.v1')
        ->and($sent[0]['MessageAttributes']['type']['StringValue'])->toBe('testing.something_happened.v1');

    $body = json_decode($sent[0]['MessageBody'], true);
    expect($body)->toMatchArray([
        'id' => $message->id,
        'type' => 'testing.something_happened.v1',
        'payload' => ['order_id' => 42, 'total_paise' => 12_345],
    ]);

    $row = $message->fresh();
    expect($row?->dispatched_at)->not->toBeNull()
        ->and($row?->attempts)->toBe(1);
});

it('sends no event when the transaction rolls back', function (): void {
    $sent = fakeSqs();

    try {
        DB::transaction(function (): void {
            app(RecordOutboxEvent::class)->handle(testEvent());

            throw new RuntimeException('business change failed');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect(OutboxMessage::query()->count())->toBe(0)
        ->and(app(DispatchOutboxMessages::class)->handle())->toBe(0)
        ->and($sent)->toHaveCount(0);
});

it('keeps a message pending and retries with backoff when SQS fails', function (): void {
    $sent = fakeSqs([
        new SqsException('SQS is down', Mockery::mock(CommandInterface::class)),
        null,
    ]);

    $message = DB::transaction(fn (): OutboxMessage => app(RecordOutboxEvent::class)->handle(testEvent()));

    expect(app(DispatchOutboxMessages::class)->handle())->toBe(0);
    $row = $message->fresh();
    expect($row?->dispatched_at)->toBeNull()
        ->and($row?->attempts)->toBe(1)
        ->and($row?->last_error)->toContain('SQS is down');

    // Not due yet (backoff 10 s).
    expect(app(DispatchOutboxMessages::class)->handle())->toBe(0);

    $this->travel(11)->seconds();

    expect(app(DispatchOutboxMessages::class)->handle())->toBe(1)
        ->and($sent)->toHaveCount(1)
        ->and($message->fresh()?->dispatched_at)->not->toBeNull();
});

it('sends to a standard (non-FIFO) queue without group or dedup id', function (): void {
    $sent = fakeSqs(queueUrl: 'https://sqs.ap-south-1.amazonaws.com/000000000000/qc-events');

    DB::transaction(fn (): OutboxMessage => app(RecordOutboxEvent::class)->handle(testEvent()));
    app(DispatchOutboxMessages::class)->handle();

    expect($sent)->toHaveCount(1)
        ->and($sent[0])->not->toHaveKey('MessageGroupId')
        ->and($sent[0])->not->toHaveKey('MessageDeduplicationId');
});

it('locks rows with SKIP LOCKED so parallel dispatchers never take the same row', function (): void {
    fakeSqs();
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    app(DispatchOutboxMessages::class)->handle();

    expect(collect($queries)->contains(fn (string $sql): bool => stripos($sql, 'for update skip locked') !== false))->toBeTrue();
});

it('refuses to record an event outside a transaction', function (): void {
    $db = Mockery::mock(ConnectionInterface::class);
    $db->shouldReceive('transactionLevel')->andReturn(0);

    (new RecordOutboxEvent($db))->handle(testEvent());
})->throws(LogicException::class);

it('runs the dispatcher job on the outbox queue, once at a time', function (): void {
    Queue::fake();

    DispatchOutboxJob::dispatch();
    DispatchOutboxJob::dispatch();

    Queue::assertPushedOn('outbox', DispatchOutboxJob::class);
    Queue::assertPushed(DispatchOutboxJob::class, 1);
});

it('schedules the dispatcher every 10 seconds', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains((string) $event->description, DispatchOutboxJob::class));

    expect($events)->toHaveCount(1)
        ->and($events->first()->repeatSeconds)->toBe(10);
});

it('dispatches from the artisan command', function (): void {
    $sent = fakeSqs();
    DB::transaction(fn (): OutboxMessage => app(RecordOutboxEvent::class)->handle(testEvent()));

    $this->artisan('outbox:dispatch')->expectsOutput('Sent 1 outbox message(s).')->assertSuccessful();
    expect($sent)->toHaveCount(1);
});

it('prunes sent messages older than the retention', function (): void {
    fakeSqs();
    DB::transaction(fn (): OutboxMessage => app(RecordOutboxEvent::class)->handle(testEvent()));
    app(DispatchOutboxMessages::class)->handle();

    $this->travel(8)->days();
    $this->artisan('model:prune', ['--model' => [OutboxMessage::class]])->assertSuccessful();

    expect(OutboxMessage::query()->count())->toBe(0);
});
