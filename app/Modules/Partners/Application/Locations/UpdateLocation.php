<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Partners\Application\Vendors\RecordVendorEvent;
use App\Modules\Partners\Application\Vendors\VendorAudit;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Support\Facades\DB;

/**
 * PATCH /vendor/v1/partners/locations/{id}: address, pin, area, hours and closed days in one save. New orders follow
 * the new values at once, open orders go on. The switch is not part of the form and does not change here.
 */
final class UpdateLocation
{
    public function __construct(
        private readonly LocationRules $rules,
        private readonly SaveClosedDays $closedDays,
        private readonly VendorAudit $audit,
        private readonly RecordVendorEvent $event,
    ) {}

    /** @param  int  $version  the version the form loaded */
    public function __invoke(VendorLocation $location, LocationData $data, int $version): void
    {
        DB::transaction(function () use ($location, $data, $version): void {
            // Always the vendor first, then the location, so two saves can't wait for each other.
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($location->vendor_id);
            $location = $vendor->locations()->lockForUpdate()->findOrFail($location->id);

            if ($location->version !== $version) {
                throw LocationException::changedByOthers();
            }

            $this->rules->check($vendor, $data, $location);

            $before = LocationSnapshot::of($location);
            $location->fill($data->address());
            // With stock in our dark stores the saved area and hours are not used, and stay as they were.
            if ($vendor->delivery_mode->usesOwnLocations()) {
                $location->fill($data->delivery());
                ($this->closedDays)($location, $data->closures);
            }
            $after = LocationSnapshot::of($location);
            $changed = LocationSnapshot::changedFields($before, $after);

            if ($changed === []) {
                return;
            }

            $location->version++;
            $location->save();

            ($this->event)($vendor, VendorEventType::LocationEdited, changedFields: $changed, locationName: $location->name);
            $this->audit->location('updated', $vendor, $location, $before, $after);
        });
    }
}
