<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Models\Product;

/** PATCH /admin/v1/catalog/products/{product}: every field of the edit form, all or nothing. */
final class UpdateProduct
{
    public function __construct(
        private readonly ChangeProduct $change,
        private readonly ProductRules $rules,
        private readonly WriteProduct $write,
        private readonly SaveProductParts $parts,
        private readonly RequireReady $ready,
    ) {}

    public function __invoke(Product $product, ProductData $data, int $version): Product
    {
        return $this->change->run($product, $version, 'product.updated', function (Product $product, ProductContext $context) use ($data): void {
            $this->rules->check($data, $context, $product);
            $this->write->fill($product, $data);
            ($this->parts)($product, $data, $context);
            $this->ready->checkForm($product, $context);
        });
    }
}
