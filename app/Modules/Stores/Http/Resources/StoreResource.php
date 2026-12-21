<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Application\Stores\StoreDetail;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A dark store as the store page and the edit form need it.
 *
 * @property StoreDetail $resource
 */
final class StoreResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $store = $this->resource->store;
        $setup = $this->resource->setup;
        $full = $this->resource->showContact;

        return [
            'id' => $store->id,
            'code' => $store->code,
            'name' => $store->name,
            'city' => [
                'id' => $store->city->id,
                'name' => $store->city->name,
                'status' => $store->city->status,
            ],
            'type' => $store->type,
            'franchise_partner' => $store->franchise_partner,
            'building_street' => $store->building_street,
            'area' => $store->area,
            'pincode' => $store->pincode,
            'landmark' => $store->landmark,
            'latitude' => $store->location->latitude,
            'longitude' => $store->location->longitude,
            'contact_name' => $store->contact_name,
            'contact_phone' => $full ? $store->contact_phone : MaskedContact::phone($store->contact_phone),
            'contact_email' => $full ? $store->contact_email : MaskedContact::email($store->contact_email),
            /** @var bool Phone and email are masked for you. */
            'contact_masked' => ! $full,
            'status' => $store->status,
            'setup' => [
                'service_area' => $setup->serviceArea,
                'timings' => $setup->timings,
            ],
            /** @var bool Not open now, and the service area and timings are there. */
            'can_open' => $store->status !== StoreStatus::Open && $setup->complete(),
            /** @var bool Closing it leaves a live city without any open store. */
            'last_open_in_live_city' => $this->resource->lastOpenInLiveCity,
            /** The last 3 times it was opened or closed, newest first. All of them: the audit log. */
            'recent_status_changes' => StoreStatusChangeResource::collection($this->resource->recentChanges),
            'created_by' => $store->created_by_name,
            /** @var int Send it back when you update the store. */
            'version' => $store->version,
            'created_at' => $store->created_at->toIso8601String(),
            'updated_at' => $store->updated_at->toIso8601String(),
        ];
    }
}
