<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Identity\Contracts\CurrentStaffMember;

/** Moves the form into the product row. Create and update share it. */
final class WriteProduct
{
    public function __construct(private readonly CurrentStaffMember $staff) {}

    public function fill(Product $product, ProductData $data): void
    {
        $product->fill([
            'name' => $data->name,
            'brand_id' => $data->brandId,
            'unbranded' => $data->unbranded,
            'category_id' => $data->categoryId,
            'tax_class_id' => $data->taxClassId,
            'description' => $data->description,
            'sold_as' => $data->soldAs,
            ...$data->label->columns(),
        ]);
        $this->status($product, $data->status);
        $this->prescription($product, $data->noPrescriptionNeeded);
    }

    public function status(Product $product, ProductStatus $status): void
    {
        if ($product->exists && $product->status === $status) {
            return;
        }

        $product->status = $status;
        $product->status_changed_at = now();
        $product->status_changed_by_name = $this->staff->name();
    }

    /** The first tick counts: who did it and when stays when other fields change. */
    private function prescription(Product $product, bool $notNeeded): void
    {
        if ($notNeeded === ($product->no_prescription_at !== null)) {
            return;
        }

        $product->no_prescription_at = $notNeeded ? now() : null;
        $product->no_prescription_by_id = $notNeeded ? $this->staff->id() : null;
        $product->no_prescription_by_name = $notNeeded ? $this->staff->name() : null;
    }
}
