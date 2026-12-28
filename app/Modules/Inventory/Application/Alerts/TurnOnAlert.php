<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Inventory\Domain\Enums\AlertChannel;
use App\Modules\Inventory\Domain\Models\StockAlert;
use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use App\Modules\Stores\Contracts\Serviceability\ServiceableStore;
use App\Support\Geo\GeoPoint;
use Illuminate\Support\Facades\DB;

/** POST /customer/v1/inventory/stock-alerts. Twice is the same as once. */
final class TurnOnAlert
{
    public function __construct(
        private readonly ChecksServiceability $places,
        private readonly FindsOffers $offers,
        private readonly CurrentCustomer $customer,
    ) {}

    public function __invoke(string $customerId, string $packSizeId, ?GeoPoint $pin, ?string $placeName): StockAlert
    {
        $place = $this->places->at(...($pin === null ? throw AlertException::notPossible('no_location') : [$pin->latitude, $pin->longitude]));
        $problem = AlertPlace::problem($place);
        if ($place->store === null || $problem !== null) {
            throw AlertException::notPossible($problem ?? 'no_store');
        }
        $offers = $this->offers->at($place, [$packSizeId])[$packSizeId] ?? throw AlertException::notPossible('not_sold_here');
        if (! AlertPlace::soldOut($offers)) {
            throw AlertException::inStock($offers);
        }

        return $this->save($customerId, $packSizeId, $offers[0]->productId, $place->store, $pin, $placeName);
    }

    private function save(string $customerId, string $packSizeId, string $productId, ServiceableStore $store, GeoPoint $pin, ?string $placeName): StockAlert
    {
        $channel = match (true) {
            $this->customer->verifiedPhone() !== null => AlertChannel::Sms,
            $this->customer->verifiedEmail() !== null => AlertChannel::Email,
            default => throw AlertException::noContact(),
        };

        return DB::transaction(function () use ($customerId, $packSizeId, $productId, $store, $pin, $placeName, $channel): StockAlert {
            // So nobody gets over the limit with several taps at once.
            DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ["inventory.alerts.{$customerId}"]);
            $same = StockAlert::query()->where('customer_id', $customerId)->where('pack_size_id', $packSizeId)->where('store_id', $store->id)->whereNull('sent_at')->first();
            if ($same?->isWaiting() === true) {
                return $same;
            }
            // Ended without a message. The customer asks again, so it starts from the beginning.
            $same?->delete();
            $limit = (int) config('inventory.alerts.max_open');
            if (StockAlert::waiting()->where('customer_id', $customerId)->count() >= $limit) {
                throw AlertException::limitReached($limit);
            }

            return StockAlert::query()->create([
                'customer_id' => $customerId, 'pack_size_id' => $packSizeId, 'product_id' => $productId, 'store_id' => $store->id, 'city_id' => $store->cityId,
                'place_name' => $placeName, 'latitude' => $pin->latitude, 'longitude' => $pin->longitude, 'channel' => $channel,
                'asked_at' => now(), 'ends_at' => now()->addDays((int) config('inventory.alerts.days')),
            ]);
        });
    }
}
