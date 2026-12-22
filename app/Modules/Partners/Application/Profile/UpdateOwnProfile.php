<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Profile;

use App\Modules\Partners\Application\Vendors\RecordVendorEvent;
use App\Modules\Partners\Application\Vendors\ShopNames;
use App\Modules\Partners\Application\Vendors\VendorAudit;
use App\Modules\Partners\Application\Vendors\VendorException;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** PATCH /vendor/v1/partners/profile. Our staff can change the same fields, so the version is shared (UpdateVendor). */
final class UpdateOwnProfile
{
    public function __construct(
        private readonly ShopNames $names,
        private readonly VendorAudit $audit,
        private readonly RecordVendorEvent $event,
    ) {}

    /** @param  int  $version  the version the form loaded */
    public function __invoke(Vendor $vendor, OwnProfileData $data, int $version): void
    {
        DB::transaction(function () use ($vendor, $data, $version): void {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);

            if ($vendor->version !== $version) {
                throw VendorException::profileChangedByOthers();
            }

            if ($this->names->takenByAnother($vendor, $data->shopName)) {
                throw ValidationException::withMessages(['shop_name' => 'Another shop in your city already uses this name.']);
            }

            $before = $vendor->only(array_keys($data->toArray()));
            $changed = array_keys(array_diff_assoc($data->toArray(), $before));

            if ($changed === []) {
                return;
            }

            $vendor->fill($data->toArray());
            $vendor->version++;
            $vendor->save();

            ($this->event)($vendor, VendorEventType::Edited, changedFields: $changed);
            $this->audit->record('updated', $vendor, $before, $data->toArray());
        });
    }
}
