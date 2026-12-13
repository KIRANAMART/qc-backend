<?php

declare(strict_types=1);

namespace App\Support\Outbox;

use App\Support\Outbox\Publishing\MessagePublisher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends pending outbox rows to the queue and marks them sent.
 *
 * Rows are locked with FOR UPDATE SKIP LOCKED, so two dispatchers never send the same row.
 * A failed send keeps the row pending and retries later with backoff.
 * If the process dies between "sent" and "commit" the row is sent again: the SQS FIFO
 * deduplication id (= outbox id) and IdempotentConsumer make that harmless.
 */
final class DispatchOutboxMessages
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly MessagePublisher $publisher,
    ) {}

    /** @return int number of messages sent */
    public function handle(?int $batchSize = null): int
    {
        $batchSize ??= (int) config('outbox.batch_size');

        return $this->db->transaction(function () use ($batchSize): int {
            /** @var Collection<int, OutboxMessage> $messages */
            $messages = OutboxMessage::query()
                ->whereNull('dispatched_at')
                ->where('available_at', '<=', now())
                ->orderBy('occurred_at')
                ->orderBy('id')
                ->limit($batchSize)
                ->lock('FOR UPDATE SKIP LOCKED')
                ->get();

            $sent = 0;

            foreach ($messages as $message) {
                try {
                    $this->publisher->publish($message);
                    $message->dispatched_at = now();
                    $sent++;
                } catch (Throwable $e) {
                    $message->available_at = now()->addSeconds($this->backoffSeconds($message->attempts + 1));
                    $message->last_error = Str::limit($e->getMessage(), 1000);
                    report($e);
                }

                $message->attempts++;
                $message->save();
            }

            return $sent;
        });
    }

    /** 10s, 20s, 40s ... capped at 15 minutes. */
    private function backoffSeconds(int $attempt): int
    {
        return (int) min(900, 10 * 2 ** ($attempt - 1));
    }
}
