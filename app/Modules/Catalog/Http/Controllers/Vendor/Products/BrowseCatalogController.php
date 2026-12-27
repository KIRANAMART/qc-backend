<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Products;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorCatalog\BrowseCatalog;
use App\Modules\Catalog\Http\Requests\Vendor\Products\BrowseCatalogRequest;
use App\Modules\Catalog\Http\Resources\Vendor\CatalogProductResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Catalog
 */
final class BrowseCatalogController
{
    /**
     * Find products to sell.
     *
     * Products on sale in the product groups you are registered for, A to Z, 20 per page (max 100). Medicines need a valid
     * drug licence. When a search finds nothing, meta.outside_groups names main categories that have it but that you can't
     * sell. Needs permission listings.view.
     */
    public function __invoke(BrowseCatalogRequest $request, CurrentShop $shop, BrowseCatalog $browse): AnonymousResourceCollection
    {
        $page = $browse($shop->get(), $request->filters());

        return CatalogProductResource::collection($page->products)->additional(['meta' => ['outside_groups' => $page->outsideGroups]]);
    }
}
