<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use App\Modules\Inventory\Domain\Models\StockAlert;

/** DELETE /customer/v1/inventory/stock-alerts/{stock_alert}. Also takes a finished one off the list. */
final class TurnOffAlert
{
    /** One that is gone, or belongs to somebody else, changes nothing. */
    public function __invoke(string $customerId, string $alertId): void
    {
        StockAlert::query()->where('customer_id', $customerId)->whereKey($alertId)->delete();
    }
}
