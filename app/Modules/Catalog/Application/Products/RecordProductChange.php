<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\PackSizes\TellPackSizeFollowers;
use App\Modules\Catalog\Application\Search\IndexProducts;
use App\Modules\Catalog\Contracts\Events\ProductCreated;
use App\Modules\Catalog\Contracts\Events\ProductSnapshot;
use App\Modules\Catalog\Contracts\Events\ProductUpdated;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Support\Outbox\RecordOutboxEvent;

/** product_created and product_updated for the other modules, and our own search index. Call it inside the transaction of the change. */
final class RecordProductChange
{
    public function __construct(
        private readonly RecordOutboxEvent $outbox,
        private readonly IndexProducts $index,
        private readonly TellPackSizeFollowers $followers,
    ) {}

    public function created(Product $product): void
    {
        $this->outbox->handle(new ProductCreated($this->snapshot($product)));
        ($this->index)([$product->id]);
        $this->followers->changed($this->packSizeIds($product));
    }

    /** @param  list<string>  $changed  names of the changed fields */
    public function updated(Product $product, array $changed): void
    {
        $this->outbox->handle(new ProductUpdated($this->snapshot($product), $changed));
        ($this->index)([$product->id]);
        if ($changed !== ['images']) {
            $this->followers->changed($this->packSizeIds($product));
        }
    }

    /** @return list<string> */
    private function packSizeIds(Product $product): array
    {
        return array_values($product->variants->map(fn (ProductVariant $variant): string => $variant->id)->all());
    }

    private function snapshot(Product $product): ProductSnapshot
    {
        return new ProductSnapshot(
            productId: $product->id,
            number: $product->displayNumber(),
            version: $product->version,
            status: $product->status->value,
            categoryId: $product->category_id,
            brandId: $product->brand_id,
            taxClassId: $product->tax_class_id,
            packSizes: array_values($product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'mrp_paise' => $variant->mrp_paise,
                'status' => $variant->status->value,
            ])->all()),
        );
    }
}
