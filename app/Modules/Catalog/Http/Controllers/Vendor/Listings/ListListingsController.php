<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\ListListings;
use App\Modules\Catalog\Http\Requests\Vendor\Listings\ListListingsRequest;
use App\Modules\Catalog\Http\Resources\Vendor\ListingResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My products
 */
final class ListListingsController
{
    /**
     * List my products.
     *
     * One row per pack size and location, A to Z, 20 per page (max 100). meta.status_counts has the numbers for the tabs:
     * everything at the location, whatever the search is. meta.waiting_requests counts new products you asked for.
     * Needs permission listings.view.
     */
    public function __invoke(ListListingsRequest $request, CurrentShop $shop, ListListings $list): AnonymousResourceCollection
    {
        $page = $list($shop->get(), $request->filters());

        return ListingResource::collection($page->rows)->additional(['meta' => [
            'status_counts' => $page->statusCounts,
            'waiting_requests' => $page->waitingRequests,
        ]]);
    }
}
