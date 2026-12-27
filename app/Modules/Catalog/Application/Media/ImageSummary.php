<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImageStatus;

/** What a screen needs to show an image that something else points to. */
final readonly class ImageSummary
{
    /** @param  array{thumb: string, card: string, full: string}|null  $sizes  null while there are none */
    public function __construct(
        public string $id,
        public string $fileName,
        public ?string $altText,
        public ImageStatus $status,
        public ?array $sizes,
    ) {}
}
