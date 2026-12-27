<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Domain\Enums\PackUnit;

final readonly class WantedSize
{
    public function __construct(
        public float $size,
        public PackUnit $unit,
        public int $mrpPaise,
        public ?string $barcode,
    ) {}

    public function label(): string
    {
        return $this->size.' '.$this->unit->value;
    }
}
