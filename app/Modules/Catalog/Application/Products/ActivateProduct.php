<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Product;

/** POST /admin/v1/catalog/products/{product}/activate: "Make active" for a draft, "Show again" for a hidden one. */
final class ActivateProduct
{
    public function __construct(
        private readonly ChangeProduct $change,
        private readonly WriteProduct $write,
        private readonly RequireReady $ready,
    ) {}

    public function __invoke(Product $product, int $version): Product
    {
        return $this->change->run($product, $version, 'product.activated', function (Product $product, ProductContext $context): void {
            if ($product->status !== ProductStatus::Active) {
                $this->ready->checkButton($product, $context);
                $this->write->status($product, ProductStatus::Active);
            }
        });
    }
}
