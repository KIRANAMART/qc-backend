<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Application\Stores\StoreView;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of Stores > Dark stores.
 *
 * @property StoreView $resource
 */
final class StoreListItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $store = $this->resource->store;
        $closed = $store->status === StoreStatus::Closed ? $store->latestStatusChange : null;

        return [
            'id' => $store->id,
            'code' => $store->code,
            'name' => $store->name,
            'city' => [
                'id' => $store->city->id,
                'name' => $store->city->name,
            ],
            'type' => $store->type,
            'status' => $store->status,
            'setup' => [
                'service_area' => $this->resource->setup->serviceArea,
                'timings' => $this->resource->setup->timings,
            ],
            /** @var StoreStatusChangeResource|null Why it is closed; null unless status is closed. */
            'closed' => $closed === null ? null : new StoreStatusChangeResource($closed),
            'area' => $store->area,
            'pincode' => $store->pincode,
            /** @var string Always masked here ("+91 98••• ••001"); the store page has the full number. */
            'contact_phone' => MaskedContact::phone($store->contact_phone),
            'updated_at' => $store->updated_at->toIso8601String(),
        ];
    }
}
