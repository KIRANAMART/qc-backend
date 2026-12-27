<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\History;

use App\Modules\Pricing\Domain\Models\PriceChange;
use Illuminate\Database\Eloquent\Builder;

/**
 * The lowest price that customers could pay in the last 30 days, for "was ₹x" texts and offers. It counts the price that was
 * valid when the 30 days began. How offers may use it is still to be confirmed by a lawyer (docs/pricing.md).
 */
final class LowestPrice
{
    public const DAYS = 30;

    /** @return int|null null = never had a price */
    public function ofStore(string $storeId, string $packSizeId): ?int
    {
        return $this->lowest(PriceChange::query()->where('store_id', $storeId)->where('pack_size_id', $packSizeId));
    }

    public function ofListing(string $listingId): ?int
    {
        return $this->lowest(PriceChange::query()->where('listing_id', $listingId));
    }

    /** @param  Builder<PriceChange>  $lines */
    private function lowest(Builder $lines): ?int
    {
        $start = now()->subDays(self::DAYS);
        $prices = [
            (clone $lines)->where('changed_at', '<=', $start)->orderByDesc('changed_at')->orderByDesc('id')->value('new_price_paise'),
            (clone $lines)->where('changed_at', '>', $start)->min('new_price_paise'),
        ];
        $prices = array_filter($prices, fn (mixed $price): bool => $price !== null);

        return $prices === [] ? null : (int) min($prices);
    }
}
