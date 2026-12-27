<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

/** The checked fields of the shared create / edit panel (CAT-W1). */
final readonly class TaxClassData
{
    public function __construct(
        public string $name,
        public string $hsnCode,
        public float $gstRate,
        public ?string $note,
    ) {}

    /** @return array{name: string, hsn_code: string, gst_rate: float, note: string|null} */
    public function toArray(): array
    {
        return ['name' => $this->name, 'hsn_code' => $this->hsnCode, 'gst_rate' => $this->gstRate, 'note' => $this->note];
    }
}
