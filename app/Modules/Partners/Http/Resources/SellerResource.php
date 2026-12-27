<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Contracts\ProductGroup;
use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A vendor as customers may know it. Never owner, tax or bank data. The GSTIN stays out too: it contains the PAN, and
 * nobody has checked yet whether customers must see it.
 *
 * @property Vendor $resource
 */
final class SellerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $vendor = $this->resource;
        $medicines = in_array(ProductGroup::BasicMedicines, $vendor->sells, true);

        return [
            'id' => $vendor->id,
            'shop_name' => $vendor->shop_name,
            /** Registered name of the business. */
            'legal_name' => $vendor->legal_name,
            /** @var array{building_street: string, area: string, pincode: string} */
            'address' => ['building_street' => $vendor->building_street, 'area' => $vendor->area, 'pincode' => $vendor->pincode],
            /** @var array{phone: string, email: string|null} The shop contact the vendor keeps in its profile. */
            'contact' => ['phone' => $vendor->contact_phone, 'email' => $vendor->contact_email],
            /** @var string|null */
            'fssai_number' => $vendor->fssai_number,
            /** @var string|null Only for vendors that sell medicines. */
            'drug_licence_number' => $medicines ? $vendor->drug_licence_number : null,
        ];
    }
}
