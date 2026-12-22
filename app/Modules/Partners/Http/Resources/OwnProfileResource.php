<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Profile\OwnProfile;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Enums\LicenceStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * The vendor's own business profile.
 *
 * @property OwnProfile $resource
 */
final class OwnProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $vendor = $this->resource->vendor;
        $city = $this->resource->city;
        $owner = $this->resource->owner;
        $private = $this->resource->showOwnerDetails;

        return [
            'id' => $vendor->id,
            /** @var string "VN-000012" */
            'number' => $vendor->displayNumber(),
            /** The part the owner can change. */
            'shop' => [
                'name' => $vendor->shop_name,
                /** @var string Mobile or landline, +91XXXXXXXXXX. For our staff and riders. */
                'phone' => $vendor->contact_phone,
                'email' => $vendor->contact_email,
            ],
            /** Changed by our staff only. */
            'sells' => $vendor->sells,
            'delivery_mode' => $vendor->delivery_mode,
            /** Checked with documents, read only. */
            'business' => [
                'legal_name' => $vendor->legal_name,
                'type' => $vendor->business_type,
                /** The shop address of the application: use it to fill in the first location. */
                'building_street' => $vendor->building_street,
                'area' => $vendor->area,
                'pincode' => $vendor->pincode,
                /** All locations are in this city, within 50 km of its centre. */
                'city' => $city === null ? null : [
                    'id' => $city->id,
                    'name' => $city->name,
                    'state' => $city->state,
                    'latitude' => $city->centre->latitude,
                    'longitude' => $city->centre->longitude,
                ],
                'gstin' => $vendor->gstin,
                'pan' => $vendor->pan,
            ],
            /** @var array{number: string, valid_until: string, status: LicenceStatus|null}|null status: null when nothing you sell needs it. */
            'fssai_licence' => $this->licence(DocumentType::FssaiLicence, $vendor, $vendor->fssai_number, $vendor->fssai_valid_until),
            /** @var array{number: string, valid_until: string, status: LicenceStatus|null}|null status: null when nothing you sell needs it. */
            'drug_licence' => $this->licence(DocumentType::DrugLicence, $vendor, $vendor->drug_licence_number, $vendor->drug_licence_valid_until),
            /** The owner's login. Null for everyone but the owner. */
            'owner' => ! $private || $owner === null ? null : [
                'name' => $owner->name,
                'phone' => $owner->phone,
                'email' => $owner->email,
            ],
            /** Null for everyone but the owner. */
            'bank_account' => ! $private ? null : [
                'name' => $vendor->bank_account_name,
                /** @var string|null Always masked. */
                'account_number' => Masked::number($vendor->bank_account_number),
                'ifsc' => $vendor->bank_ifsc,
            ],
            /** The "Get ready to sell" steps. Products come with the Catalog module. */
            'setup' => [
                'password_set' => $owner !== null && $owner->status !== 'invited',
                /** @var bool One location has hours, radius and delivery time (dark_store_stock: just one location). */
                'location_ready' => $vendor->delivery_mode->usesOwnLocations()
                    ? (int) $vendor->ready_locations_count > 0
                    : (int) $vendor->locations_count > 0,
            ],
            /** @var int Send it back when you save. */
            'version' => $vendor->version,
            'updated_at' => $vendor->updated_at->toIso8601String(),
        ];
    }

    /** @return array{number: string, valid_until: string, status: LicenceStatus|null}|null */
    private function licence(DocumentType $type, Vendor $vendor, ?string $number, ?Carbon $validUntil): ?array
    {
        if ($number === null || $validUntil === null) {
            return null;
        }

        return [
            'number' => $number,
            'valid_until' => $validUntil->toDateString(),
            'status' => in_array($type, DocumentType::requiredFor($vendor->sells), true) ? LicenceStatus::of($validUntil) : null,
        ];
    }
}
