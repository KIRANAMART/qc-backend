<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** GET /admin/v1/pricing/prices/{pack_size}: one pack size in every store the staff member may see. */
final class ShowPackSizePrices
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly ViewStorePrices $view,
    ) {}

    public function __invoke(string $packSizeId): PackSizePrices
    {
        $packSizes = $this->packSizes->byIds([$packSizeId]);
        $packSize = $packSizes[$packSizeId] ?? throw new ModelNotFoundException;

        return new PackSizePrices($packSize, $this->packSizes->pictures([$packSizeId])[$packSizeId] ?? null, ($this->view)($this->stores->all(), $packSizes));
    }
}
