<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Catalog\Application\Search\CountSearch;
use App\Modules\Catalog\Application\Search\SearchProducts;
use App\Modules\Catalog\Http\Requests\Customer\SearchProductsRequest;
use App\Modules\Catalog\Http\Resources\Customer\SearchPageResource;
use App\Modules\Catalog\Http\Resources\Customer\ShopProductResource;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Catalog
 */
final class SearchProductsController
{
    /**
     * Search products.
     *
     * Only products sold at the customer's place, 24 per page, with the same cards and filters as a category page plus
     * the category. All words must fit the name, brand or category. Wrong spelling and Hindi words in English letters
     * are understood; meta.details.outcome says what was done. No result is a 200 with an empty list. No login needed.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, DeliveryLocation::DESCRIPTION, required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(SearchProductsRequest $request, FindsShopPlace $places, SearchProducts $search, CountSearch $count): AnonymousResourceCollection
    {
        $place = $places->for(DeliveryLocation::from($request));
        $page = $search($place, $request->text(), $request->filters(), $request->categories(), $request->sort(), $request->page(), $request->perPage());
        $count($place, $page, (string) $request->ip());

        return ShopProductResource::collection($page->products)->additional(['meta' => ['details' => new SearchPageResource($page)]]);
    }
}
