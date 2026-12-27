<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Shared;

use App\Modules\Pricing\Domain\Enums\PriceSource;

/** Who changed a price, and why. */
final readonly class Author
{
    /** @param  string|null  $name  null = the system */
    public function __construct(
        public PriceSource $source,
        public ?string $id = null,
        public ?string $name = null,
        public ?string $note = null,
        public ?string $fileId = null,
    ) {}
}
