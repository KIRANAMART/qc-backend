<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Application\Shared\CatalogAudit;
use App\Modules\Catalog\Domain\Models\Brand;

final class BrandAudit
{
    public function __construct(private readonly CatalogAudit $audit) {}

    /** @return array<string, mixed> the audited fields as plain values */
    public static function snapshot(Brand $brand): array
    {
        return [
            'name' => $brand->name,
            'price_rule' => $brand->price_rule->value,
            'max_discount_percent' => $brand->max_discount_percent,
            'registered' => $brand->registered_at !== null,
            'status' => $brand->status->value,
            'image_id' => $brand->image_id,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, Brand $brand, array $before = [], array $after = []): void
    {
        $this->audit->record($action, 'brand', $brand->id, $before, $after);
    }
}
