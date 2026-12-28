<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Inventory\Application\Alerts\ListAlerts;
use App\Modules\Inventory\Application\Alerts\TurnOnAlert;
use App\Modules\Inventory\Http\Requests\Customer\TurnOnAlertRequest;
use App\Modules\Inventory\Http\Resources\Customer\StockAlertResource;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\JsonResponse;

/**
 * @tags Availability
 */
final class TurnOnStockAlertController
{
    /**
     * Tell me when it is back.
     *
     * "Notify me" for one pack size that is sold out at this address. One SMS, or one email without a confirmed mobile number. Ends
     * after 30 days. Always 200, also when it was on already. 409: IN_STOCK with the sellers that have it, ALERT_LIMIT_REACHED (30
     * open ones), ALERT_NOT_POSSIBLE with a reason (no_location, no_store, store_closed, not_sold_here), ALERT_NEEDS_CONTACT. At most
     * 20 changes per minute.
     */
    #[HeaderParameter(DeliveryLocation::HEADER, 'Latitude,longitude of the delivery address. Needed here.', required: true, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(TurnOnAlertRequest $request, CurrentCustomer $customer, TurnOnAlert $turnOn, ListAlerts $list): JsonResponse
    {
        $alert = $turnOn((string) $customer->id(), $request->packSizeId(), DeliveryLocation::from($request), $request->placeName());

        return (new StockAlertResource($list->describe([$alert])[0]))->response()->setStatusCode(200);
    }
}
