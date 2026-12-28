<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use Illuminate\Support\Carbon;

/** An address that ends after a few minutes. */
final readonly class FileLink
{
    public function __construct(
        public string $url,
        public string $fileName,
        public Carbon $expiresAt,
    ) {}
}
