<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationEvent;
use Illuminate\Support\Facades\DB;

/** Copies the checked details of an application into a new vendor. The application stays as it was approved. */
final class CreateVendorFromApplication
{
    private const COPIED = ['shop_name', 'legal_name', 'business_type', 'city_id', 'building_street', 'area', 'pincode',
        'sells', 'delivery_mode', 'gstin', 'pan', 'fssai_number', 'fssai_valid_until', 'drug_licence_number',
        'drug_licence_valid_until', 'bank_account_name', 'bank_account_number', 'bank_ifsc'];

    public function __construct(private readonly RecordAudit $audit) {}

    public function __invoke(VendorApplication $application, VendorApplicationEvent $approval): Vendor
    {
        $vendor = new Vendor;
        foreach (self::COPIED as $field) {
            $vendor->setAttribute($field, $application->getAttribute($field));
        }

        $vendor->forceFill([
            'number' => (int) DB::scalar("select nextval('partners.vendor_number')"),
            'application_id' => $application->id,
            'contact_name' => $application->owner_name,
            'contact_phone' => $application->owner_phone,
            'contact_email' => $application->owner_email,
            'approved_by_id' => $approval->staff_id,
            'approved_by_name' => $approval->by_name,
            'approved_at' => $approval->happened_at,
        ])->save();

        $this->audit->record('partners', 'vendor.created', 'vendor', $vendor->id, after: [
            'number' => $vendor->displayNumber(),
            'shop_name' => $vendor->shop_name,
            'delivery_mode' => $vendor->delivery_mode->value,
            'application' => $application->displayNumber(),
        ], cityId: $vendor->city_id);

        return $vendor;
    }
}
