<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Product;

/**
 * DELETE /admin/v1/catalog/products/{product}: only a draft, which was never on sale. Its name, SKUs and barcodes are
 * free again, its images stay in the library.
 */
final class DeleteProduct
{
    public function __construct(
        private readonly ProductTransaction $transaction,
        private readonly LoadProductContext $context,
        private readonly SaveRecord $record,
        private readonly ProductAudit $audit,
    ) {}

    public function __invoke(Product $product): void
    {
        $this->transaction->run(function () use ($product): void {
            $product = Product::query()->findOrFail($product->id);
            if ($product->status !== ProductStatus::Draft) {
                throw CatalogException::productWasOnSale($product->name);
            }

            $before = ProductAudit::snapshot($product, ($this->context)());
            // They would keep an attribute value or an image "in use" for ever. The audit entry still names them.
            $product->images()->delete();
            $product->answers()->delete();
            $product->variants()->delete();
            $this->record->delete($product);
            $this->audit->record('product.deleted', $product, before: $before);
        });
    }
}
