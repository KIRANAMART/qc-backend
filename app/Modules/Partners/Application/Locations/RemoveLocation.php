<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Partners\Application\Vendors\RecordVendorEvent;
use App\Modules\Partners\Application\Vendors\VendorAudit;
use App\Modules\Partners\Contracts\CleansUpRemovedLocation;
use App\Modules\Partners\Contracts\CountsOpenVendorOrders;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Support\Facades\DB;

/** DELETE /vendor/v1/partners/locations/{id}: only when it is switched off and has no open order. */
final class RemoveLocation
{
    /** @param  iterable<CleansUpRemovedLocation>  $others  modules with data of the location */
    public function __construct(
        private readonly CountsOpenVendorOrders $orders,
        private readonly VendorAudit $audit,
        private readonly RecordVendorEvent $event,
        #[Tag(CleansUpRemovedLocation::class)]
        private readonly iterable $others,
    ) {}

    public function __invoke(VendorLocation $location): void
    {
        DB::transaction(function () use ($location): void {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($location->vendor_id);
            $location = $vendor->locations()->lockForUpdate()->findOrFail($location->id);

            // The switch means nothing for a vendor with stock in our dark stores.
            if ($location->switched_on && $vendor->delivery_mode->usesOwnLocations()) {
                throw LocationException::switchedOn();
            }

            $open = $this->orders->byLocation($vendor->id)[$location->id] ?? 0;
            if ($open > 0) {
                throw LocationException::openOrders($open);
            }

            $before = LocationSnapshot::of($location);
            $location->delete();
            foreach ($this->others as $other) {
                $other->locationRemoved($vendor->id, $location->id);
            }

            ($this->event)($vendor, VendorEventType::LocationRemoved, locationName: $location->name);
            $this->audit->location('removed', $vendor, $location, before: $before);
        });
    }
}
