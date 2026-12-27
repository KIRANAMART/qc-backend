<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

/** Search and filter of the media library. */
final readonly class ImageFilters
{
    public const SHOW = ['all', 'in_use', 'unused', 'no_alt_text', 'failed'];

    public function __construct(
        public ?string $search = null,
        public string $show = 'all',
        public int $perPage = 40,
    ) {}
}
