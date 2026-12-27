<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** What an upload is for. It only decides how small the picture may be. */
enum ImagePurpose: string
{
    case Product = 'product';
    case Category = 'category';
    case Brand = 'brand';

    /** Pixels on the shorter side, after cropping. */
    public function minPixels(): int
    {
        return $this === self::Product ? 800 : 512;
    }
}
