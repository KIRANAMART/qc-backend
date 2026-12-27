<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Pricing\Application\History\RecordPriceChanges;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\StorePrice;

/** The only place that saves prices of our own stores, each with its history line and event. Call it inside PriceTransaction. */
final class WriteStorePrices
{
    private const CHUNK = 500;

    public function __construct(private readonly RecordPriceChanges $record) {}

    /**
     * @param  list<StorePriceWrite>  $writes
     * @return int how many prices changed
     */
    public function __invoke(array $writes, Author $author): int
    {
        $rows = $changes = [];
        $now = now();
        foreach ($writes as $write) {
            [$row, $decision] = [$write->row, $write->decision];
            $priceMoved = $decision->pricePaise !== $row?->price_paise;
            $byHandChanged = ($decision->origin === PriceOrigin::Hand) !== ($row?->origin === PriceOrigin::Hand);
            $ruleId = $decision->rule?->id;
            $costMoved = $write->costPaise !== $row?->cost_paise;
            if (! $priceMoved && ! $costMoved && $decision->origin === $row?->origin && $ruleId === $row?->rule_id
                && $decision->oldMrpPaise === $row?->old_mrp_paise && ($row === null || $row->mrp_paise === $write->packSize->mrpPaise || $write->packSize->mrpPaise === null)) {
                continue;
            }
            // Someone who has the price open must notice it. An MRP or rule behind the same price does not matter to them.
            $noticed = $priceMoved || $byHandChanged || $costMoved;
            $rows[] = [
                'id' => $row->id ?? (new StorePrice)->newUniqueId(),
                'store_id' => $write->store->id,
                'pack_size_id' => $write->packSize->id,
                'product_id' => $write->packSize->productId,
                'price_paise' => $decision->pricePaise,
                'origin' => $decision->origin?->value,
                'rule_id' => $ruleId,
                'cost_paise' => $write->costPaise,
                'mrp_paise' => $write->packSize->mrpPaise ?? $row?->mrp_paise,
                'old_mrp_paise' => $decision->oldMrpPaise,
                'started_at' => $priceMoved ? $now : $row?->started_at,
                'updated_by_id' => $noticed ? $author->id : $row?->updated_by_id,
                'updated_by_name' => $noticed ? $author->name : $row?->updated_by_name,
                'version' => ($row->version ?? 0) + ($noticed || $row === null ? 1 : 0),
                'created_at' => $row->created_at ?? $now,
                'updated_at' => $noticed || $row === null ? $now : $row->updated_at,
            ];
            if ($decision->pricePaise !== null && ($priceMoved || ($byHandChanged && $author->source !== PriceSource::Mrp))) {
                $changes[] = [
                    'store_id' => $write->store->id, 'listing_id' => null, 'vendor_id' => null, 'location_id' => null, 'city_id' => $write->store->cityId,
                    'product_id' => $write->packSize->productId, 'pack_size_id' => $write->packSize->id,
                    'old_price_paise' => $row?->price_paise, 'new_price_paise' => $decision->pricePaise, 'mrp_paise' => (int) $write->packSize->mrpPaise,
                    'rule_id' => $ruleId, 'rule_name' => $decision->rule?->name,
                    'note' => null,
                ];
            }
        }
        foreach (array_chunk($rows, self::CHUNK) as $some) {
            StorePrice::query()->upsert($some, ['store_id', 'pack_size_id']);
        }
        ($this->record)($changes, $author);

        return count(array_filter($changes, fn (array $change): bool => $change['old_price_paise'] !== $change['new_price_paise']));
    }
}
