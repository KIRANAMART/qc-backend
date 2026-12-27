<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\AddListings;
use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\DescribeListings;
use App\Modules\Catalog\Http\Requests\Vendor\Listings\AddListingsRequest;
use App\Modules\Catalog\Http\Resources\Vendor\ListingResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags My products
 */
final class AddListingsController
{
    /**
     * Add a product from the catalog.
     *
     * One listing for each size and location, all or nothing. Ones that exist are skipped, so it is safe to send again (200
     * when nothing was new). They start as to_finish until they have a price and a stock count. 403 VENDOR_GROUP_NOT_ALLOWED
     * or DRUG_LICENCE_NOT_VALID, 409 PRODUCT_NOT_ON_SALE or LISTING_LIMIT_REACHED. Needs permission listings.manage.
     *
     * @status 201
     *
     * @response array{data: list<ListingResource>, meta: array{added: int, already_there: int}}
     */
    public function __invoke(AddListingsRequest $request, CurrentShop $shop, AddListings $add, DescribeListings $describe): JsonResponse
    {
        $vendor = $shop->get();
        $saved = $add($vendor, $request->productId(), $request->packSizeIds(), $request->locationIds());

        return ListingResource::collection($describe->many($vendor, $saved->ids()))
            ->additional(['meta' => ['added' => count($saved->added), 'already_there' => count($saved->alreadyThere)]])
            ->response()
            ->setStatusCode($saved->added === [] ? 200 : 201);
    }
}
