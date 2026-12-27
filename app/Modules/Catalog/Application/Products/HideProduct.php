<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Product;

/** POST /admin/v1/catalog/products/{product}/hide: off sale everywhere, prices and stock are kept. */
final class HideProduct
{
    public function __construct(
        private readonly ChangeProduct $change,
        private readonly WriteProduct $write,
    ) {}

    public function __invoke(Product $product, int $version): Product
    {
        return $this->change->run($product, $version, 'product.hidden', function (Product $product): void {
            if ($product->status === ProductStatus::Draft) {
                throw CatalogException::productIsDraft($product->name);
            }
            $this->write->status($product, ProductStatus::Hidden);
        });
    }
}
