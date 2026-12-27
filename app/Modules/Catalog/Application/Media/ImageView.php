<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Models\Image;

final readonly class ImageView
{
    /** @param  array{thumb: string, card: string, full: string}|null  $sizes */
    public function __construct(
        public Image $image,
        public ?array $sizes,
        public int $uses,
    ) {}
}
