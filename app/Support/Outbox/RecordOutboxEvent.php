<?php

declare(strict_types=1);

namespace App\Support\Outbox;

use Illuminate\Database\ConnectionInterface;
use LogicException;

/**
 * Saves an event in the outbox, in the caller's DB transaction.
 * Commit = the event will be sent; rollback = the event is gone with the rest of the change.
 */
final class RecordOutboxEvent
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function handle(OutboxEvent $event): OutboxMessage
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException('Record outbox events inside DB::transaction() together with the change they describe.');
        }

        $now = now();

        return OutboxMessage::query()->create([
            'type' => $event->type(),
            'payload' => $event->payload(),
            'occurred_at' => $now,
            'available_at' => $now,
        ]);
    }
}
