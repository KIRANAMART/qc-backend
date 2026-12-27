<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Catalog\Application\Shop\ShowProductPage;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Resources\Customer\ProductPageResource;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\Request;

/**
 * @tags Catalog
 */
final class ShowProductController
{
    /**
     * Show a product.
     *
     * By id or number (PR-000482), with its sizes, everybody who sells them at the customer's place, the label and similar
     * products. A product that is not sold there is still a 200 (availability not_sold_here); an unknown, draft or hidden
     * one is a 404. No login needed.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, DeliveryLocation::DESCRIPTION, required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(Request $request, Product $product, FindsShopPlace $places, ShowProductPage $show): ProductPageResource
    {
        return new ProductPageResource($show($places->for(DeliveryLocation::from($request)), $product));
    }
}
