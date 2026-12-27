<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Domain\Models\PriceUpdate;
use App\Modules\Pricing\Infrastructure\Jobs\RunPriceUpdate;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** A few prices at once, many in the background. Call it inside the transaction of the change behind it. */
final class UpdatePrices
{
    public function __construct(private readonly RecalculatePrices $recalculate) {}

    /**
     * @param  array<string, DarkStoreSummary>  $stores
     * @param  list<string>  $packSizeIds
     * @return PriceUpdate|null the work in the background; null = done already
     */
    public function __invoke(array $stores, array $packSizeIds, string $reason, Author $by, ?string $ruleId = null): ?PriceUpdate
    {
        if (count($stores) * count($packSizeIds) <= (int) config('pricing.prices_at_once')) {
            ($this->recalculate)($stores, $packSizeIds, $by);

            return null;
        }
        $update = PriceUpdate::query()->create([
            'rule_id' => $ruleId, 'reason' => $reason, 'store_ids' => array_keys($stores), 'pack_size_ids' => $packSizeIds, 'actor_id' => $by->id, 'actor_name' => $by->name,
        ]);
        RunPriceUpdate::dispatch($update->id)->afterCommit();

        return $update;
    }
}
