<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\VendorProductRequestPhoto;

/** A vendor photo whose file is copied for the media library; the image row follows in the transaction. */
final readonly class CopiedPhoto
{
    public function __construct(
        public VendorProductRequestPhoto $photo,
        public Image $image,
    ) {}
}
