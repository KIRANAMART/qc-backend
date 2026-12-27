<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use Illuminate\Support\Carbon;

final readonly class UploadLink
{
    public function __construct(
        public string $uploadId,
        public string $url,
        public string $contentType,
        public Carbon $expiresAt,
    ) {}
}
