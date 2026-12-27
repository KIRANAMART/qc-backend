<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Catalog\Application\Search\ListPopularWords;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @tags Catalog
 */
final class ListPopularWordsController
{
    /**
     * List popular searches.
     *
     * Up to 8 words searched most at the customer's store in 7 days, filled up with a list of ours. Each has something
     * in stock there. Kept for an hour. Can be empty. No login needed.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, DeliveryLocation::DESCRIPTION, required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(Request $request, FindsShopPlace $places, ListPopularWords $popular): JsonResponse
    {
        return response()->json([
            'data' => [
                /** @var list<string> Best first. */
                'words' => $popular($places->for(DeliveryLocation::from($request))),
            ],
        ]);
    }
}
