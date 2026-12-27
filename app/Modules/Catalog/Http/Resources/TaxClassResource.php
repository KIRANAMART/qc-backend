<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\TaxClasses\TaxClassView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A tax class as staff see it in Catalog > Tax and HSN.
 *
 * @property TaxClassView $resource
 */
final class TaxClassResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $taxClass = $this->resource->taxClass;

        return [
            'id' => $taxClass->id,
            'name' => $taxClass->name,
            'hsn_code' => $taxClass->hsn_code,
            /** @var float Percent, included in the prices. */
            'gst_rate' => $taxClass->gst_rate,
            'note' => $taxClass->note,
            /** @var int All products with this tax class, all statuses. */
            'products' => $this->resource->products,
            /** @var int Send it back when you update the tax class. */
            'version' => $taxClass->version,
            /** @var string|null Staff member of the last change. */
            'updated_by' => $taxClass->updated_by_name,
            'created_at' => $taxClass->created_at->toIso8601String(),
            'updated_at' => $taxClass->updated_at->toIso8601String(),
        ];
    }
}
