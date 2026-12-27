<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

use App\Modules\Catalog\Application\Shared\CatalogAudit;
use App\Modules\Catalog\Domain\Models\TaxClass;

final class TaxClassAudit
{
    public function __construct(private readonly CatalogAudit $audit) {}

    /** @return array<string, mixed> the audited fields as plain values */
    public static function snapshot(TaxClass $taxClass): array
    {
        return ['name' => $taxClass->name, 'hsn_code' => $taxClass->hsn_code, 'gst_rate' => $taxClass->gst_rate, 'note' => $taxClass->note];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, TaxClass $taxClass, array $before = [], array $after = []): void
    {
        $this->audit->record($action, 'tax_class', $taxClass->id, $before, $after);
    }
}
