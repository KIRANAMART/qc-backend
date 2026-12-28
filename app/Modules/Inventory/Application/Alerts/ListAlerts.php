<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Domain\Models\StockAlert;

/** GET /customer/v1/inventory/stock-alerts: waiting ones first, the newest first. Finished ones stay a few days. */
final class ListAlerts
{
    public function __construct(private readonly FindsPackSizes $packSizes) {}

    /** @return list<AlertView> */
    public function __invoke(string $customerId): array
    {
        $since = now()->subDays((int) config('inventory.alerts.keep_days'));
        $alerts = StockAlert::query()->where('customer_id', $customerId)
            ->where(fn ($query) => $query->where('sent_at', '>', $since)->orWhere(fn ($unsent) => $unsent->whereNull('sent_at')->where('ends_at', '>', $since)))
            ->orderByDesc('asked_at')->orderByDesc('id')->get();

        return $this->describe(array_values($alerts->sortBy(fn (StockAlert $alert): int => $alert->isWaiting() ? 0 : 1)->all()));
    }

    /**
     * @param  list<StockAlert>  $alerts
     * @return list<AlertView>
     */
    public function describe(array $alerts): array
    {
        $ids = array_values(array_unique(array_map(fn (StockAlert $alert): string => $alert->pack_size_id, $alerts)));
        [$packSizes, $pictures] = [$this->packSizes->byIds($ids), $this->packSizes->pictures($ids)];

        return array_map(fn (StockAlert $alert): AlertView => new AlertView($alert, $packSizes[$alert->pack_size_id] ?? null, $pictures[$alert->pack_size_id] ?? null), $alerts);
    }
}
