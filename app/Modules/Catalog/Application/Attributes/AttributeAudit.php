<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Application\Shared\CatalogAudit;
use App\Modules\Catalog\Domain\Models\Attribute;

final class AttributeAudit
{
    public function __construct(private readonly CatalogAudit $audit) {}

    /** @return array<string, mixed> the audited fields as plain values, read fresh from the database */
    public static function snapshot(Attribute $attribute): array
    {
        $attribute->load(['values', 'categories']);

        return [
            'name' => $attribute->name,
            'type' => $attribute->type->value,
            'belongs_to' => $attribute->belongs_to->value,
            'used_in' => $attribute->used_in->value,
            'categories' => $attribute->categories->pluck('name')->all(),
            'values' => $attribute->values->pluck('label')->all(),
            'required' => $attribute->required,
            'status' => $attribute->status->value,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, Attribute $attribute, array $before = [], array $after = []): void
    {
        $this->audit->record($action, 'attribute', $attribute->id, $before, $after);
    }
}
