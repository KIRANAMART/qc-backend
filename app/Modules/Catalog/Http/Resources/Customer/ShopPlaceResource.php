<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Whose products and prices these are.
 *
 * @property ShopPlace $resource
 */
final class ShopPlaceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $serves = $this->resource->serviceability;

        return [
            /** delivers: of the customer's own place, can be ordered. main_store: no place was sent, or no store is near. nearest_store: we don't deliver there, these are of the nearest store in the city. */
            'kind' => $this->resource->kind,
            /** @var array{id: string, name: string, open_now: bool}|null Null when only vendors deliver there, or when we have no store yet. */
            'store' => $serves->store === null ? null : ['id' => $serves->store->id, 'name' => $serves->store->name, 'open_now' => $serves->serviceable],
            /** @var array{id: string, name: string}|null */
            'city' => $serves->city === null ? null : ['id' => $serves->city->id, 'name' => $serves->city->name],
            /** @var int|null Delivery time of our store, only while it is open. */
            'eta_minutes' => $serves->etaMinutes,
            /** @var string|null Indian time, only while our store is closed. Null when nobody knows yet. */
            'next_opening_at' => $serves->nextOpeningAt?->format(DateTimeInterface::ATOM),
            /** @var string|null "Closed for Diwali" */
            'closure_name' => $serves->closureName,
        ];
    }
}
