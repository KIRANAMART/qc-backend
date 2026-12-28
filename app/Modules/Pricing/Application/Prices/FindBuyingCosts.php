<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Pricing\Contracts\Costs\FindsBuyingCosts;
use App\Modules\Pricing\Domain\Models\StorePrice;

final class FindBuyingCosts implements FindsBuyingCosts
{
    public function of(string $storeId, array $packSizeIds): array
    {
        return StorePrice::query()->toBase()->where('store_id', $storeId)->whereIn('pack_size_id', $packSizeIds)->whereNotNull('cost_paise')
            ->pluck('cost_paise', 'pack_size_id')->map(fn (mixed $cost): int => (int) $cost)->all();
    }
}
