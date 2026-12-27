<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Vendor;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class SendMrpRequestRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'listing_id' => ['required', 'ulid'],
            // As printed on the new pack, with all taxes.
            'mrp_paise' => $this->moneyRule(),
            // Photo of the printed MRP, from POST /vendor/v1/catalog/product-requests/uploads.
            'upload_id' => ['required', 'ulid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['mrp_paise.*' => 'Enter the MRP on the pack, like 255.00.', 'upload_id.*' => 'Add a photo, so we can check the MRP.'];
    }

    public function listingId(): string
    {
        return (string) $this->id('listing_id');
    }

    public function uploadId(): string
    {
        return (string) $this->id('upload_id');
    }
}
