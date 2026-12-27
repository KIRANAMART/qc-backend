<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Catalog\Application\Search\SuggestSearches;
use App\Modules\Catalog\Http\Requests\Customer\SuggestSearchesRequest;
use App\Modules\Catalog\Http\Resources\Customer\SuggestionsResource;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use Dedoc\Scramble\Attributes\HeaderParameter;

/**
 * @tags Catalog
 */
final class SuggestSearchesController
{
    /**
     * Suggest searches while typing.
     *
     * Up to 5 words, 1 category and 3 products with something in stock at the customer's place; a sold out product comes
     * last. Has its own limit of 60 calls a minute. No login needed.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, DeliveryLocation::DESCRIPTION, required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(SuggestSearchesRequest $request, FindsShopPlace $places, SuggestSearches $suggest): SuggestionsResource
    {
        return new SuggestionsResource($suggest($places->for(DeliveryLocation::from($request)), $request->text()));
    }
}
