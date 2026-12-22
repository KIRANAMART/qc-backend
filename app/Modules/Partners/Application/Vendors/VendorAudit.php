<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;

/**
 * Audit entries of a vendor and its locations. They carry the city, so its city head may read them, and never contain tax,
 * licence or bank numbers. The audit log masks the phone and email.
 */
final class VendorAudit
{
    public function __construct(
        private readonly RecordAudit $audit,
        private readonly CurrentVendorUser $vendorUser,
    ) {}

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, Vendor $vendor, array $before = [], array $after = [], ?string $reason = null): void
    {
        $this->write("vendor.{$action}", 'vendor', $vendor->id, $vendor, $before, $after, $reason);
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function location(string $action, Vendor $vendor, VendorLocation $location, array $before = [], array $after = []): void
    {
        $this->write("vendor_location.{$action}", 'vendor_location', $location->id, $vendor, $before, [...$after, 'vendor_id' => $vendor->id]);
    }

    /**
     * The actor column of the audit log holds staff ids, so a vendor user goes into the changes, as in the Identity module.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function write(string $action, string $type, string $id, Vendor $vendor, array $before, array $after, ?string $reason = null): void
    {
        if ($this->vendorUser->id() !== null) {
            $after['changed_by_vendor_user'] = $this->vendorUser->id();
        }

        $this->audit->record('partners', $action, $type, $id, before: $before, after: $after, reason: $reason, cityId: $vendor->city_id);
    }

    /**
     * The fields of the edit form.
     *
     * @return array{shop_name: string, sells: list<string>, contact_phone: string, contact_email: string|null, delivery_mode: string}
     */
    public static function snapshot(Vendor $vendor): array
    {
        return [
            'shop_name' => $vendor->shop_name,
            'sells' => array_map(fn (ProductGroup $group): string => $group->value, $vendor->sells),
            'contact_phone' => $vendor->contact_phone,
            'contact_email' => $vendor->contact_email,
            'delivery_mode' => $vendor->delivery_mode->value,
        ];
    }
}
