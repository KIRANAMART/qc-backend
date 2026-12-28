<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use App\Modules\Inventory\Domain\Models\StockAlert;

/** Whoever has bought a product needs no message about it any more, from whatever seller it came. */
final class ForgetBoughtAlerts
{
    /** @param  list<string>  $packSizeIds */
    public function __invoke(string $customerId, array $packSizeIds): void
    {
        StockAlert::query()->where('customer_id', $customerId)->whereIn('pack_size_id', $packSizeIds)->whereNull('sent_at')->delete();
    }
}
