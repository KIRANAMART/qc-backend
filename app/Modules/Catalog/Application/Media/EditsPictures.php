<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImageSize;

/** The picture library behind the resize job. */
interface EditsPictures
{
    /** Null when it is not a JPG, PNG or WebP. */
    public function inspect(string $contents): ?Picture;

    /**
     * The original as JPG: upright, on white, without camera and place data.
     *
     * @throws UnreadablePicture
     */
    public function clean(string $contents): string;

    /**
     * Square WebP files, never larger than the original.
     *
     * @param  array{x: int, y: int, size: int, rotate: int}|null  $crop  null = the whole picture on a white square
     * @return array<value-of<ImageSize>, string> size => file
     *
     * @throws UnreadablePicture
     */
    public function shopSizes(string $contents, ?array $crop): array;
}
