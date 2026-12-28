<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Customer;

use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Inventory\Application\Alerts\ListAlerts;
use App\Modules\Inventory\Http\Resources\Customer\StockAlertResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Availability
 */
final class ListStockAlertsController
{
    /**
     * List my back in stock messages.
     *
     * Waiting ones first, the newest first. Finished ones stay 7 days.
     */
    public function __invoke(CurrentCustomer $customer, ListAlerts $list): AnonymousResourceCollection
    {
        return StockAlertResource::collection($list((string) $customer->id()));
    }
}
