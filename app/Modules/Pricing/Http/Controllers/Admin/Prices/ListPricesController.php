<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Prices;

use App\Modules\Pricing\Application\Prices\ListStorePrices;
use App\Modules\Pricing\Application\Prices\StorePriceView;
use App\Modules\Pricing\Http\Requests\Admin\Prices\ListPricesRequest;
use App\Modules\Pricing\Http\Resources\StorePriceListItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Prices
 */
final class ListPricesController
{
    /**
     * List the prices of a store.
     *
     * Every active pack size of the catalog, with or without a price, A to Z, 20 per page (max 100). meta.status_counts has the
     * numbers for the tabs, for the same search and filters. A store outside your cities is 404. Needs permission
     * pricing.price-list.view.
     */
    public function __invoke(ListPricesRequest $request, ListStorePrices $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());
        $rows = $page->rows->through(fn (StorePriceView $view): StorePriceListItemResource => new StorePriceListItemResource($view, $page->pictures[$view->packSize->id] ?? null));

        return StorePriceListItemResource::collection($rows->withPath($request->url())->withQueryString())->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}
