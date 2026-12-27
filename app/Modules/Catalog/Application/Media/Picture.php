<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

/** Facts read from the first bytes of a picture, without opening it. */
final readonly class Picture
{
    /** @param  int  $width  of the upright picture; phones store it lying on its side */
    public function __construct(
        public string $mimeType,
        public int $width,
        public int $height,
    ) {}
}
