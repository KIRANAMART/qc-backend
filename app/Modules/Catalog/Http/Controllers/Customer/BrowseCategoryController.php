<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Catalog\Application\Shop\BrowseCategory;
use App\Modules\Catalog\Http\Requests\Customer\BrowseCategoryRequest;
use App\Modules\Catalog\Http\Resources\Customer\CategoryPageResource;
use App\Modules\Catalog\Http\Resources\Customer\ShopProductResource;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Catalog
 */
final class BrowseCategoryController
{
    /**
     * List the products of a category.
     *
     * By slug, any level, with everything below it. Only products sold at the customer's place, 24 per page, with page
     * numbers. meta.details has the category, its menus and the filters with counts. An unknown or hidden category is a
     * 404, one without products is an empty list. No login needed.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, DeliveryLocation::DESCRIPTION, required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(string $categorySlug, BrowseCategoryRequest $request, FindsShopPlace $places, BrowseCategory $browse): AnonymousResourceCollection
    {
        $page = $browse($places->for(DeliveryLocation::from($request)), $categorySlug, $request->filters(), $request->sort(), $request->page(), $request->perPage());

        return ShopProductResource::collection($page->products)->additional(['meta' => ['details' => new CategoryPageResource($page)]]);
    }
}
