<?php

declare(strict_types=1);

namespace App\Support\Outbox;

/**
 * An event a module wants other modules (or other services) to hear about.
 * Record it with RecordOutboxEvent inside the same DB transaction as the business change.
 */
interface OutboxEvent
{
    /** Stable event name, e.g. "orders.order_placed.v1". */
    public function type(): string;

    /** @return array<string, mixed> JSON-serialisable data. Ids and values only, never secrets or PII beyond what consumers need. */
    public function payload(): array;
}
