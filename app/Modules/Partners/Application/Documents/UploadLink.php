<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use App\Modules\Partners\Domain\Models\VendorApplicationUpload;

final readonly class UploadLink
{
    public function __construct(
        public VendorApplicationUpload $upload,
        public string $url,
        public string $contentType,
    ) {}
}
