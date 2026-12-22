<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Application\Vendors\VendorAudit;
use App\Modules\Partners\Domain\Enums\VendorLocationStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Support\Facades\DB;

/**
 * POST /vendor/v1/partners/locations/{id}/switch-on and /switch-off: start or stop new orders. Orders already placed go
 * on. Already in that state is fine, so a double tap is no error. The version stays, because the form has no switch.
 */
final class SwitchLocation
{
    public function __construct(
        private readonly CurrentVendorUser $user,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(VendorLocation $location, bool $on): void
    {
        DB::transaction(function () use ($location, $on): void {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($location->vendor_id);
            $location = $vendor->locations()->lockForUpdate()->findOrFail($location->id);

            if (! $vendor->delivery_mode->usesOwnLocations()) {
                throw LocationException::stockInDarkStores();
            }

            if ($on && $location->status() === VendorLocationStatus::Setup) {
                throw LocationException::notReady();
            }

            if ($location->switched_on === $on) {
                return;
            }

            $location->fill([
                'switched_on' => $on,
                'switched_at' => now(),
                'switched_by_id' => $this->user->id(),
                'switched_by_name' => $this->user->name(),
            ])->save();

            $this->audit->location($on ? 'switched_on' : 'switched_off', $vendor, $location,
                ['taking_orders' => ! $on], ['taking_orders' => $on]);
        });
    }
}
