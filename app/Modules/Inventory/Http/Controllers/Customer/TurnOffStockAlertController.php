<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Customer;

use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Inventory\Application\Alerts\TurnOffAlert;
use Illuminate\Http\Response;

/**
 * @tags Availability
 */
final class TurnOffStockAlertController
{
    /**
     * Turn a back in stock message off.
     *
     * Also takes a finished one off the list. Always 204, also when it is gone already. Undo = turn it on again.
     */
    public function __invoke(string $stockAlert, CurrentCustomer $customer, TurnOffAlert $turnOff): Response
    {
        $turnOff((string) $customer->id(), strtolower($stockAlert));

        return response()->noContent();
    }
}
