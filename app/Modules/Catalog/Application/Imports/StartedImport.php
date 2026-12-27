<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\FileLink;
use App\Modules\Catalog\Domain\Models\FileJob;

final readonly class StartedImport
{
    public function __construct(
        public FileJob $job,
        public FileLink $upload,
    ) {}
}
