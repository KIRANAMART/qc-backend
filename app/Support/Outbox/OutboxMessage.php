<?php

declare(strict_types=1);

namespace App\Support\Outbox;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One row of the transactional outbox (table outbox_messages).
 *
 * @property string $id
 * @property string $type
 * @property array<string, mixed> $payload
 * @property Carbon $occurred_at
 * @property Carbon $available_at
 * @property Carbon|null $dispatched_at
 * @property int $attempts
 * @property string|null $last_error
 */
final class OutboxMessage extends Model
{
    use HasUuids;
    use MassPrunable;

    public $timestamps = false;

    protected $table = 'outbox_messages';

    /**
     * Only what RecordOutboxEvent writes. Dispatch state (attempts, last_error, dispatched_at)
     * is set attribute by attribute (KAN-70: no open mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = ['type', 'payload', 'occurred_at', 'available_at'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'occurred_at' => 'immutable_datetime',
            'available_at' => 'immutable_datetime',
            'dispatched_at' => 'immutable_datetime',
            'attempts' => 'integer',
        ];
    }

    /**
     * `php artisan model:prune` removes sent messages after outbox.prune_after_days.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()
            ->whereNotNull('dispatched_at')
            ->where('dispatched_at', '<', now()->subDays((int) config('outbox.prune_after_days')));
    }

    /** JSON body sent to the queue. */
    public function toEnvelope(): string
    {
        return (string) json_encode([
            'id' => $this->id,
            'type' => $this->type,
            'occurred_at' => $this->occurred_at->toIso8601ZuluString(),
            'payload' => $this->payload,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
