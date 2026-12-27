<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Vendor;

use App\Modules\Pricing\Application\VendorPrices\ListVendorPrices;
use App\Modules\Pricing\Http\Requests\Vendor\ListVendorPricesRequest;
use App\Modules\Pricing\Http\Resources\Vendor\VendorPriceResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My prices
 */
final class ListVendorPricesController
{
    /**
     * List my prices.
     *
     * One row per pack size and location that you sell, A to Z, 20 per page (max 100). meta.status_counts has the numbers for the
     * tabs, for the same search and filters. Needs permission prices.view.
     */
    public function __invoke(ListVendorPricesRequest $request, ListVendorPrices $list): AnonymousResourceCollection
    {
        $page = $list($request->search(), $request->listingId(), $request->validated('status') === 'no_price', (int) ($request->validated('page') ?? 1), (int) ($request->validated('per_page') ?? 20));

        return VendorPriceResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}
