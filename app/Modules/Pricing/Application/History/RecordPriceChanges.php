<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\History;

use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Contracts\Events\PriceChanged;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Support\Outbox\RecordOutboxEvent;

/** The history lines and the events of changed prices. Call it inside the transaction of the change. */
final class RecordPriceChanges
{
    private const CHUNK = 500;

    public function __construct(private readonly RecordOutboxEvent $outbox) {}

    /**
     * @param  list<array{store_id: string|null, listing_id: string|null, vendor_id: string|null, location_id: string|null, city_id: string|null, product_id: string, pack_size_id: string, old_price_paise: int|null, new_price_paise: int, mrp_paise: int, rule_id: string|null, rule_name: string|null, note: string|null}>  $changes
     */
    public function __invoke(array $changes, Author $author): void
    {
        $now = now();
        $lines = array_map(fn (array $change): array => [
            ...$change,
            'id' => (new PriceChange)->newUniqueId(),
            'source' => $author->source->value,
            'actor_id' => $author->id,
            'actor_name' => $author->name,
            'price_file_id' => $author->fileId,
            'note' => $change['note'] ?? $author->note,
            'changed_at' => $now,
        ], $changes);
        foreach (array_chunk($lines, self::CHUNK) as $some) {
            PriceChange::query()->insert($some);
        }

        // Back to a rule that gives the same price is in the history, but nobody pays anything else.
        $moved = array_values(array_filter($lines, fn (array $line): bool => $line['old_price_paise'] !== $line['new_price_paise']));
        foreach (array_chunk($moved, PriceChanged::PER_EVENT) as $some) {
            $this->outbox->handle(new PriceChanged(array_map(fn (array $line): array => [
                'store_id' => $line['store_id'], 'listing_id' => $line['listing_id'], 'vendor_id' => $line['vendor_id'], 'product_id' => $line['product_id'], 'pack_size_id' => $line['pack_size_id'],
                'old_price_paise' => $line['old_price_paise'], 'new_price_paise' => $line['new_price_paise'], 'mrp_paise' => $line['mrp_paise'], 'source' => $line['source'],
            ], $some)));
        }
    }
}
