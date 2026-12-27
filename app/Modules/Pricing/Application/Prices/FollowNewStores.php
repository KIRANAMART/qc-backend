<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use App\Modules\Stores\Contracts\Stores\FollowsNewStores;

/** A new store gets the prices of the rules, so it does not start with an empty list. */
final class FollowNewStores implements FollowsNewStores
{
    public function __construct(
        private readonly FindsDarkStores $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly UpdatePrices $update,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function storeAdded(string $storeId): void
    {
        $store = array_intersect_key($this->stores->all(), [$storeId => true]);
        ($this->update)($store, $this->packSizes->search(new PackSizeSearch), 'New store', new Author(PriceSource::Rule, $this->staff->id(), $this->staff->name()));
    }
}
