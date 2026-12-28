<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Availability;

use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Inventory\Application\Alerts\AlertPlace;
use App\Modules\Inventory\Domain\Models\StockAlert;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use App\Modules\Stores\Contracts\Serviceability\ShopPlaceKind;
use App\Support\Geo\GeoPoint;

/** GET /customer/v1/inventory/availability: what product cards, the product page and the sheets say about stock. */
final class ListAvailability
{
    public function __construct(
        private readonly FindsShopPlace $shop,
        private readonly FindsOffers $offers,
        private readonly CurrentCustomer $customer,
    ) {}

    /**
     * @param  list<string>  $packSizeIds
     * @return list<SizeAvailability> what nobody sells there is left out
     */
    public function __invoke(?GeoPoint $pin, array $packSizeIds): array
    {
        $place = $this->shop->for($pin);
        $offers = $this->offers->at($place->serviceability, $packSizeIds);
        $canAskHere = $place->kind === ShopPlaceKind::Delivers && AlertPlace::problem($place->serviceability) === null;
        $customerId = $this->customer->id();
        $alerts = $customerId === null || $place->serviceability->store === null ? []
            : StockAlert::waiting()->where('customer_id', $customerId)->where('store_id', $place->serviceability->store->id)
                ->whereIn('pack_size_id', array_keys($offers))->pluck('id', 'pack_size_id')->all();

        $sizes = [];
        foreach ($packSizeIds as $id) {
            if (isset($offers[$id])) {
                $sizes[] = new SizeAvailability($id, $offers[$id], $canAskHere && AlertPlace::soldOut($offers[$id]), $alerts[$id] ?? null);
            }
        }

        return $sizes;
    }
}
