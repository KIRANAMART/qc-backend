<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Vendor;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class CopyVendorPricesRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'listing_ids' => ['required', 'list', 'max:20'],
            'listing_ids.*' => ['required', 'ulid'],
            // Your own locations.
            'location_ids' => ['required', 'list', 'max:50'],
            'location_ids.*' => ['required', 'ulid'],
            // true = yes, changes of more than 50% are right.
            'confirm_unusual' => ['sometimes', 'boolean'],
        ];
    }

    /** @return list<string> */
    public function listingIds(): array
    {
        return $this->ids('listing_ids');
    }

    /** @return list<string> */
    public function locationIds(): array
    {
        return $this->ids('location_ids');
    }
}
