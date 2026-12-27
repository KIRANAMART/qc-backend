# Outbox and queues (KAN-45)

Modules tell each other (and later other services) what happened through **events**. To never lose an event and never send one for a change that was rolled back, we use a **transactional outbox**.

## Flow

```
module action ── DB::transaction ──┬─ business rows
                                   └─ outbox_messages row   (RecordOutboxEvent)
scheduler (every 10 s) ── DispatchOutboxJob (Horizon queue "outbox")
        └─ DispatchOutboxMessages: pending rows FOR UPDATE SKIP LOCKED ─► SQS ─► mark dispatched_at
consumer ── IdempotentConsumer::consume() ── processed_messages (consumer, message_id) ─► process()
```

- Commit = event is sent; rollback = no row, nothing sent.
- One row is taken by one dispatcher only (`SKIP LOCKED`). With a FIFO queue (`.fifo`) the outbox id is the SQS deduplication id, so a resend after a crash is dropped by SQS. Consumers are idempotent anyway (SQS is at-least-once).
- Send failed: row stays pending, `attempts`/`last_error` set, retried after 10 s, 20 s, 40 s ... max 15 min.
- Sent rows are deleted after `OUTBOX_PRUNE_AFTER_DAYS` (default 7) by the daily `model:prune`.

## Use it

```php
// 1. An event class (in the module's Contracts, so other modules can read its type and payload)
final class OrderPlaced implements OutboxEvent
{
    public function __construct(private int $orderId) {}
    public function type(): string { return 'orders.order_placed.v1'; }
    public function payload(): array { return ['order_id' => $this->orderId]; }
}

// 2. Record it in the same transaction as the change (outside a transaction it throws)
DB::transaction(function () use ($recordEvent) {
    $order = Order::create([...]);
    $recordEvent->handle(new OrderPlaced($order->id));   // RecordOutboxEvent
});

// 3. A consumer
final class SendOrderConfirmation extends IdempotentConsumer
{
    protected function process(InboundMessage $message): void { /* ... */ }
}
```

Event names: `<module>.<what_happened>.v<N>`. Payload = ids and values, no secrets. Change the shape = new version.

## Config (`config/outbox.php`)

| Env | Default | Meaning |
|---|---|---|
| `OUTBOX_DRIVER` | `log` | `sqs` or `log` (local dev without AWS) |
| `OUTBOX_SQS_QUEUE_URL` | | FIFO queue URL, e.g. `.../qc-events.fifo` |
| `OUTBOX_SQS_ENDPOINT` | | LocalStack only: `http://localstack:4566` |
| `OUTBOX_BATCH_SIZE` | `100` | rows per run |
| `OUTBOX_PRUNE_AFTER_DAYS` | `7` | keep sent rows |

On EKS the pod's IAM role gives SQS access; leave `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY` empty there.

## Processes

| Compose service | Command | Does |
|---|---|---|
| `worker` | `php artisan horizon` | runs queues `default`, `outbox`, `media` (product pictures) and `files` (imports and exports), the last two one job at a time |
| `scheduler` | `php artisan schedule:work` | queues the dispatcher every 10 s, daily prune |

Manual run: `php artisan outbox:dispatch`.

Which queues Horizon works on depends on `APP_ENV` (`environments` in `config/horizon.php`). `*` covers `dev`, `staging` and `prod` (KAN-381). Check a running worker with `php artisan horizon:supervisors`: it must list `supervisor-1`, `supervisor-media` and `supervisor-files`.

## Horizon dashboard

`/horizon`. Local: open. Everywhere else: browser login with `HORIZON_ADMIN_USER` and the bcrypt hash in `HORIZON_ADMIN_PASSWORD_HASH` (from AWS Secrets Manager). Not set = closed. Hash: `php -r "echo password_hash('pw', PASSWORD_BCRYPT), PHP_EOL;"`; in `.env` put the hash in single quotes. Replace with the admin role check when backend admin auth exists.
