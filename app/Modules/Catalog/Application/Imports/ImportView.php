<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Domain\Models\FileJob;

/** An import with its numbers. */
final readonly class ImportView
{
    /**
     * @param  array<string, int>  $counts  see CountImport
     * @param  int|null  $firstWaitingLine  where it goes on
     */
    public function __construct(
        public FileJob $job,
        public array $counts,
        public ?int $firstWaitingLine,
    ) {}
}
