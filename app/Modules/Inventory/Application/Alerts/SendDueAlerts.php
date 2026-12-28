<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Inventory\Contracts\Events\BackInStock;
use App\Modules\Inventory\Domain\Models\StockAlert;
use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use App\Support\Outbox\RecordOutboxEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Some minutes after the restock: whoever can still buy it gets into the event, all in one. A corrected typing mistake sends
 * nothing. Only during the day; what comes back at night waits for the morning and is looked at again then.
 */
final class SendDueAlerts
{
    public function __construct(
        private readonly ChecksServiceability $places,
        private readonly FindsOffers $offers,
        private readonly RecordOutboxEvent $outbox,
    ) {}

    /** @return int customers who get a message */
    public function __invoke(): int
    {
        $hour = CarbonImmutable::now('Asia/Kolkata')->hour;
        if ($hour < (int) config('inventory.alerts.from_hour') || $hour >= (int) config('inventory.alerts.until_hour')) {
            return 0;
        }
        $sent = 0;
        foreach (StockAlert::waiting()->where('check_at', '<=', now())->toBase()->distinct()->orderBy('store_id')->orderBy('pack_size_id')->get(['store_id', 'pack_size_id']) as $due) {
            try {
                $sent += DB::transaction(fn (): int => $this->decide($due->store_id, $due->pack_size_id));
            } catch (Throwable $e) {
                // One product must not hold back the others.
                report($e);
            }
        }

        return $sent;
    }

    private function decide(string $storeId, string $packSizeId): int
    {
        $alerts = StockAlert::waiting()->where('store_id', $storeId)->where('pack_size_id', $packSizeId)->where('check_at', '<=', now())->orderBy('id')->lockForUpdate()->get();
        $ready = [];
        foreach ($alerts->groupBy(fn (StockAlert $alert): string => "{$alert->latitude},{$alert->longitude}") as $atOnePlace) {
            $offers = $this->offers->at($this->places->at($atOnePlace[0]->latitude, $atOnePlace[0]->longitude), [$packSizeId])[$packSizeId] ?? [];
            if (array_any($offers, fn (Offer $offer): bool => $offer->canSellNow())) {
                array_push($ready, ...$atOnePlace);
            } else {
                // Closed now: look again soon. Sold out again, hidden, or not at this address: wait for the next restock.
                $again = AlertPlace::soldOut($offers) ? null : now()->addMinutes((int) config('inventory.alerts.wait_minutes'));
                StockAlert::query()->whereKey($atOnePlace->modelKeys())->update(['check_at' => $again]);
            }
        }
        foreach (array_chunk($ready, BackInStock::PER_EVENT) as $some) {
            $this->record($some);
        }

        return count($ready);
    }

    /** @param  non-empty-list<StockAlert>  $alerts */
    private function record(array $alerts): void
    {
        StockAlert::query()->whereKey(array_map(fn (StockAlert $alert): string => $alert->id, $alerts))->update(['sent_at' => now(), 'check_at' => null]);
        $this->outbox->handle(new BackInStock($alerts[0]->pack_size_id, $alerts[0]->product_id, $alerts[0]->store_id, $alerts[0]->city_id, array_map(fn (StockAlert $alert): array => [
            'alert_id' => $alert->id, 'customer_id' => $alert->customer_id, 'channel' => $alert->channel->value, 'place_name' => $alert->place_name,
        ], $alerts)));
    }
}
