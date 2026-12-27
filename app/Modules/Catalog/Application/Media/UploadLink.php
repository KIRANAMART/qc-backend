<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Models\ImageUpload;

final readonly class UploadLink
{
    public function __construct(
        public ImageUpload $upload,
        public string $url,
        public string $contentType,
    ) {}
}
