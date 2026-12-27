<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

/** What an uploaded picture may be (CAT-W2, Media library). */
final class PictureLimits
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    public const MAX_SIDE = 8000;

    /** An open picture takes 4 bytes per pixel, so this keeps the worker below about 250 MB. */
    public const MAX_PIXELS = 25_000_000;

    /** The real type, found inside the file. */
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];
}
