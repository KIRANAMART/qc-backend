<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use Illuminate\Support\Facades\DB;

/** Finished alerts are deleted after some days. Only how many people waited stays, for the buyers (no screen yet). */
final class CleanUpAlerts
{
    /** @return int products and stores with new numbers */
    public function __invoke(): int
    {
        $until = now()->subDays((int) config('inventory.alerts.keep_days'));

        return DB::affectingStatement('WITH gone AS (
                DELETE FROM inventory.stock_alerts WHERE sent_at <= ? OR (sent_at IS NULL AND ends_at <= ?) RETURNING store_id, pack_size_id, sent_at
            ) INSERT INTO inventory.stock_alert_totals AS t (store_id, pack_size_id, asked, sent)
            SELECT store_id, pack_size_id, count(*), count(sent_at) FROM gone GROUP BY store_id, pack_size_id
            ON CONFLICT (store_id, pack_size_id) DO UPDATE SET asked = t.asked + excluded.asked, sent = t.sent + excluded.sent', [$until, $until]);
    }
}
