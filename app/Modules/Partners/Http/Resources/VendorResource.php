<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Vendors\VendorDetail;
use App\Modules\Partners\Domain\Enums\VendorAttention;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A vendor as the vendor page and the edit form need it.
 *
 * @property VendorDetail $resource
 */
final class VendorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $vendor = $this->resource->vendor;
        $full = $this->resource->showPrivate;
        $number = fn (?string $value): ?string => $full ? $value : Masked::number($value);
        $owner = $this->resource->owner;
        $ownLocations = $vendor->delivery_mode->usesOwnLocations();
        $locations = (int) $vendor->locations_count;
        $open = (int) $vendor->open_locations_count;
        $suspension = $vendor->status === VendorStatus::Suspended ? $vendor->latestSuspension : null;

        return [
            'id' => $vendor->id,
            /** @var string "VN-000012" */
            'number' => $vendor->displayNumber(),
            'status' => $vendor->status,
            /** Who suspended it, when and why. Only while suspended. */
            'suspension' => $suspension === null ? null : new VendorEventResource($suspension),
            /** @var int Orders placed and not finished. 0 until the Orders module exists. */
            'open_orders' => $this->resource->openOrders,
            /** @var VendorAttention|null What to look at first, as in the list. */
            'attention' => VendorAttention::for($vendor, $locations, $open),
            /** @var string|null The first last day of the licences this vendor needs. */
            'licence_ends_on' => $vendor->nextLicenceEnd()?->toDateString(),
            /** @var bool Tax, licence, bank and owner details are masked for you. */
            'private_masked' => ! $full,

            'business' => [
                'shop_name' => $vendor->shop_name,
                'legal_name' => $vendor->legal_name,
                'type' => $vendor->business_type,
                'city' => [
                    'id' => $vendor->city_id,
                    'name' => $this->resource->city?->name,
                    'state' => $this->resource->city?->state,
                ],
                'building_street' => $vendor->building_street,
                'area' => $vendor->area,
                'pincode' => $vendor->pincode,
                'sells' => $vendor->sells,
                'delivery_mode' => $vendor->delivery_mode,
                'gstin' => $number($vendor->gstin),
                'pan' => $number($vendor->pan),
                'fssai_number' => $number($vendor->fssai_number),
                'fssai_valid_until' => $vendor->fssai_valid_until?->toDateString(),
                'drug_licence_number' => $number($vendor->drug_licence_number),
                'drug_licence_valid_until' => $vendor->drug_licence_valid_until?->toDateString(),
            ],
            /** The owner's login. */
            'owner' => $owner === null ? null : [
                'name' => $owner->name,
                'phone' => $full ? $owner->phone : Masked::phone($owner->phone),
                'email' => $full ? $owner->email : Masked::email($owner->email),
                /** @var 'invited'|'active'|'inactive' invited = never set a password. */
                'status' => $owner->status,
                /** @var bool The link has expired: offer resend-owner-invite. */
                'invite_expired' => $owner->inviteExpired,
                'invited_at' => $owner->invitedAt?->toIso8601String(),
                'last_login_at' => $owner->lastLoginAt?->toIso8601String(),
            ],
            /** Of the shop, for our staff and riders. */
            'contact' => [
                /** @var string Mobile or landline, +91XXXXXXXXXX. */
                'phone' => $vendor->contact_phone,
                'email' => $vendor->contact_email,
            ],
            'bank_account' => [
                'name' => $full ? $vendor->bank_account_name : Masked::name($vendor->bank_account_name),
                /** @var string|null Always masked. The full number: reveal-bank-account. */
                'account_number' => Masked::number($vendor->bank_account_number),
                'ifsc' => $number($vendor->bank_ifsc),
            ],

            /** The "Ready to sell" steps. Products come with the Catalog module. */
            'setup' => [
                'owner_signed_in' => $owner?->lastLoginAt !== null,
                /** @var bool One location has hours, radius and delivery time (dark_store_stock: just one location). */
                'location_ready' => $ownLocations ? (int) $vendor->ready_locations_count > 0 : $locations > 0,
            ],
            'locations' => [
                'total' => $locations,
                /** @var int Always 0 for dark_store_stock. */
                'open' => $ownLocations ? $open : 0,
            ],

            'application' => [
                'id' => $vendor->application_id,
                /** @var string "VA-000131" */
                'number' => (string) $vendor->application->displayNumber(),
            ],
            'approved_by_name' => $vendor->approved_by_name,
            'approved_at' => $vendor->approved_at->toIso8601String(),
            /** What staff and the vendor changed since the approval, newest first, at most 10. All of it: audit log. */
            'history' => VendorEventResource::collection($vendor->events),
            /** @var int Send it back when you save the edit form. */
            'version' => $vendor->version,
            'created_at' => $vendor->created_at->toIso8601String(),
            'updated_at' => $vendor->updated_at->toIso8601String(),
        ];
    }
}
