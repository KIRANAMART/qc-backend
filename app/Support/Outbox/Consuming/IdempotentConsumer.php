<?php

declare(strict_types=1);

namespace App\Support\Outbox\Consuming;

use Illuminate\Support\Facades\DB;

/**
 * Base class for event handlers. Queues deliver "at least once", so the same message can
 * arrive twice; this class runs process() only once per (consumer, message id).
 *
 * The "processed" mark and the handler's own writes share one transaction: if process()
 * throws, the mark is rolled back too and the message can be retried.
 */
abstract class IdempotentConsumer
{
    /** @return bool true when processed now, false when it was a duplicate */
    final public function consume(InboundMessage $message): bool
    {
        return DB::transaction(function () use ($message): bool {
            $inserted = DB::table('processed_messages')->insertOrIgnore([
                'consumer' => $this->consumerName(),
                'message_id' => $message->id,
                'processed_at' => now(),
            ]);

            if ($inserted === 0) {
                return false;
            }

            $this->process($message);

            return true;
        });
    }

    abstract protected function process(InboundMessage $message): void;

    /** Override only if you rename the class and must keep the old dedup history. */
    protected function consumerName(): string
    {
        return static::class;
    }
}
