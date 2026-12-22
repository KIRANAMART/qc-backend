<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Application\Vendors\RecordVendorEvent;
use App\Modules\Partners\Application\Vendors\VendorAudit;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Support\Facades\DB;

/** POST /vendor/v1/partners/locations. A new location never takes orders by itself: the vendor switches it on. */
final class CreateLocation
{
    public function __construct(
        private readonly LocationRules $rules,
        private readonly SaveClosedDays $closedDays,
        private readonly CurrentVendorUser $user,
        private readonly VendorAudit $audit,
        private readonly RecordVendorEvent $event,
    ) {}

    public function __invoke(Vendor $vendor, LocationData $data): VendorLocation
    {
        return DB::transaction(function () use ($vendor, $data): VendorLocation {
            // The vendor row is the lock for the limit and the unique name.
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);

            if ($vendor->locations()->count() >= LocationRules::MAX_LOCATIONS) {
                throw LocationException::tooMany(LocationRules::MAX_LOCATIONS);
            }

            $this->rules->check($vendor, $data);

            $location = new VendorLocation(['vendor_id' => $vendor->id, 'created_by_name' => $this->user->name(),
                ...$data->address(), ...$data->delivery()]);
            $location->save();
            ($this->closedDays)($location, $data->closures);

            ($this->event)($vendor, VendorEventType::LocationAdded, locationName: $location->name);
            $this->audit->location('created', $vendor, $location, after: LocationSnapshot::of($location));

            return $location;
        });
    }
}
