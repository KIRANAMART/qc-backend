<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Pricing\Application\Quotes\ListShopPrices;
use App\Modules\Pricing\Http\Requests\Customer\ListShopPricesRequest;
use App\Modules\Pricing\Http\Resources\Customer\PackSizePricesResource;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Prices and bill
 */
final class ListShopPricesController
{
    /**
     * List the prices of pack sizes.
     *
     * For product cards, the size sheet and the seller sheet: price, MRP, "% off MRP" and the lowest price of 30 days, of every
     * seller. At most 100 pack sizes. What nobody sells there is left out. The place is the one of the shop pages.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, DeliveryLocation::DESCRIPTION, required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(ListShopPricesRequest $request, FindsShopPlace $shop, ListShopPrices $list): AnonymousResourceCollection
    {
        return PackSizePricesResource::collection(array_values($list($shop->for(DeliveryLocation::from($request))->serviceability, $request->packSizeIds())));
    }
}
