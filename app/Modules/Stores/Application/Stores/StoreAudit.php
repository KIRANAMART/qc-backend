<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Stores\Domain\Models\DarkStore;

/** Audit entries of a store. They carry city and store id, so its city head and manager may read them. */
final class StoreAudit
{
    public function __construct(private readonly RecordAudit $audit) {}

    /** @return array<string, mixed> the audited fields as plain values */
    public static function snapshot(DarkStore $store): array
    {
        return [
            'code' => $store->code,
            'name' => $store->name,
            'type' => $store->type->value,
            'franchise_partner' => $store->franchise_partner,
            'building_street' => $store->building_street,
            'area' => $store->area,
            'pincode' => $store->pincode,
            'landmark' => $store->landmark,
            'latitude' => $store->location->latitude,
            'longitude' => $store->location->longitude,
            'contact_name' => $store->contact_name,
            'contact_phone' => $store->contact_phone,
            'contact_email' => $store->contact_email,
            'status' => $store->status->value,
        ];
    }

    /** @param  array<string, mixed>  $before */
    public function record(string $action, DarkStore $store, array $before = [], ?string $reason = null): void
    {
        $this->change($action, $store, $before, self::snapshot($store), $reason);
    }

    /**
     * For what belongs to a store but is not a field of it: service area, hours, closures.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function change(string $action, DarkStore $store, array $before, array $after, ?string $reason = null): void
    {
        $this->audit->record('stores', $action, 'store', $store->id, before: $before, after: $after,
            reason: $reason, cityId: $store->city_id, storeId: $store->id);
    }
}
