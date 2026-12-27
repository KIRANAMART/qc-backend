<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Domain\Enums\RequestPhotoKind;

/** A photo in the form: a new upload, or one of the request that is sent again. */
final readonly class PickedPhoto
{
    public function __construct(
        public RequestPhotoKind $kind,
        public ?string $uploadId,
        public ?string $photoId,
    ) {}
}
