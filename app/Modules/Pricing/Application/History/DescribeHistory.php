<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\History;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** Names of products, stores and vendors, as they are now. */
final class DescribeHistory
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly FindsDarkStores $stores,
        private readonly FindsVendorShops $vendors,
    ) {}

    /**
     * @param  list<PriceChange>  $changes
     * @return list<HistoryLine>
     */
    public function __invoke(array $changes): array
    {
        $changes = collect($changes);
        $packSizes = $this->packSizes->byIds(array_values($changes->pluck('pack_size_id')->unique()->all()));
        $stores = $changes->contains(fn (PriceChange $change): bool => $change->store_id !== null) ? $this->stores->all() : [];
        $vendors = $this->vendors->byIds(array_values($changes->pluck('vendor_id')->filter()->unique()->all()));

        return array_values($changes->map(fn (PriceChange $change): HistoryLine => new HistoryLine(
            $change, $packSizes[$change->pack_size_id] ?? null, $stores[(string) $change->store_id] ?? null, $vendors[(string) $change->vendor_id] ?? null))->all());
    }
}
