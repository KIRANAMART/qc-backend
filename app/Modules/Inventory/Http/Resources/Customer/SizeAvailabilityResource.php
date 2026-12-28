<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Customer;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Inventory\Application\Alerts\AlertPlace;
use App\Modules\Inventory\Application\Availability\SizeAvailability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The stock of one pack size at the place of the customer.
 *
 * @property SizeAvailability $resource
 */
final class SizeAvailabilityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'pack_size_id' => $this->resource->packSizeId,
            /** @var bool No seller has it. */
            'sold_out' => AlertPlace::soldOut($this->resource->offers),
            /** @var bool Show "Notify me". False without an address, and while our store is closed. */
            'can_notify' => $this->resource->canAsk,
            /** @var string|null The signed-in customer waits for it already: the id to turn it off. */
            'stock_alert_id' => $this->resource->alertId,
            /** @var list<SellerStockResource> The seller you get without choosing comes first. */
            'sellers' => array_map(fn (Offer $offer): SellerStockResource => new SellerStockResource($offer), $this->resource->offers),
        ];
    }
}
