<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Prices;

use App\Modules\Pricing\Application\Prices\ShowPackSizePrices;
use App\Modules\Pricing\Http\Resources\PackSizePricesResource;

/**
 * @tags Prices
 */
final class ShowPriceController
{
    /**
     * Show a pack size in all stores.
     *
     * Its price in every store you may see, for "Set price" and "Copy to other stores". Needs permission pricing.price-list.view.
     */
    public function __invoke(string $pack_size, ShowPackSizePrices $show): PackSizePricesResource
    {
        return new PackSizePricesResource($show(strtolower($pack_size)));
    }
}
