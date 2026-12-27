<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\ProductRequests;

/** The same form, filled with the old answers. Photos of the old request can be used again. */
final class SendProductRequestAgainRequest extends ProductRequestRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // A new upload, or photo_id.
            'photos.*.upload_id' => ['nullable', 'required_without:photos.*.photo_id', 'prohibits:photos.*.photo_id', 'ulid', 'distinct:ignore_case'],
            // A photo of the old request.
            'photos.*.photo_id' => ['nullable', 'ulid', 'distinct:ignore_case'],
        ];
    }
}
