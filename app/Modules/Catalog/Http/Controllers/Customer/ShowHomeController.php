<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Catalog\Application\Shop\BuildHomeFeed;
use App\Modules\Catalog\Http\Resources\Customer\HomeFeedResource;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\Request;

/**
 * @tags Catalog
 */
final class ShowHomeController
{
    /**
     * Show the home page.
     *
     * Main categories and rows of products that are in stock at the customer's place. A row with fewer than 4 products is
     * left out, except where only vendors deliver. No login needed. If it fails, GET /catalog/categories still has all
     * categories.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, DeliveryLocation::DESCRIPTION, required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(Request $request, FindsShopPlace $places, BuildHomeFeed $home): HomeFeedResource
    {
        return new HomeFeedResource($home($places->for(DeliveryLocation::from($request))));
    }
}
