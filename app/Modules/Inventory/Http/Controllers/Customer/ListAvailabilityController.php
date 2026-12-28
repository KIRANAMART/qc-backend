<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Inventory\Application\Availability\ListAvailability;
use App\Modules\Inventory\Http\Requests\Customer\ListAvailabilityRequest;
use App\Modules\Inventory\Http\Resources\Customer\SizeAvailabilityResource;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Availability
 */
final class ListAvailabilityController
{
    /**
     * List the stock of pack sizes.
     *
     * For product cards, the size sheet and the seller sheet: "Only 3 left", the most per order and "Notify me", for every seller. At
     * most 100 pack sizes. What nobody sells there is left out. The place is the one of the shop pages. Works without login; with
     * login it also says which messages are on.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, DeliveryLocation::DESCRIPTION, required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(ListAvailabilityRequest $request, ListAvailability $list): AnonymousResourceCollection
    {
        return SizeAvailabilityResource::collection($list(DeliveryLocation::from($request), $request->packSizeIds()));
    }
}
