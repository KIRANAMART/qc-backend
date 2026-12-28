<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use Illuminate\Support\Facades\DB;

/**
 * Finds out that somebody has pieces again of what customers wait for. It looks at the stock instead of listening to each change,
 * so it can't miss one that happens in the same moment as a tap on "Notify me", and saving stock stays fast.
 */
final class NoticeRestock
{
    /** @return int alerts to look at again in some minutes */
    public function __invoke(): int
    {
        // Vendors in the city may not serve the address. SendDueAlerts asks the catalog about each address.
        return DB::update('UPDATE inventory.stock_alerts a SET check_at = ? WHERE a.sent_at IS NULL AND a.check_at IS NULL AND a.ends_at > ? AND EXISTS (
            SELECT 1 FROM inventory.stock_items i WHERE i.pack_size_id = a.pack_size_id AND (i.store_id = a.store_id OR (i.location_id IS NOT NULL AND i.city_id = a.city_id))
                AND i.on_hand > i.reserved AND i.sold_out_at IS NULL)', [now()->addMinutes((int) config('inventory.alerts.wait_minutes')), now()]);
    }
}
