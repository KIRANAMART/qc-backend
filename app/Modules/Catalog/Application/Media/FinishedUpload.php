<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Models\Image;

final readonly class FinishedUpload
{
    /** @param  bool  $alreadyInLibrary  the same file was there, so nothing was added */
    public function __construct(
        public Image $image,
        public bool $alreadyInLibrary,
    ) {}
}
