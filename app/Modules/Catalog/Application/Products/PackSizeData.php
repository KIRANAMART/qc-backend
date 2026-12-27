<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\PackUnit;

final readonly class PackSizeData
{
    /**
     * @param  string|null  $id  null = new
     * @param  string|null  $sku  null = made for you, or keep the saved one
     * @param  list<AnswerData>  $answers  attributes that belong to each pack size
     */
    public function __construct(
        public ?string $id,
        public float $size,
        public PackUnit $unit,
        public ?int $mrpPaise,
        public ?string $sku,
        public ?string $barcode,
        public CatalogStatus $status,
        public array $answers,
    ) {}

    /** "500 ml" */
    public function label(): string
    {
        return $this->size.' '.$this->unit->value;
    }
}
