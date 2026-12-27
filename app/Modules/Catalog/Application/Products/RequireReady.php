<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Product;

/** An Active product has everything a customer must see. Throwing rolls the whole save back. */
final class RequireReady
{
    public function __construct(private readonly ProductGaps $gaps) {}

    /** For a save of the form: one error per field. */
    public function checkForm(Product $product, ProductContext $context): void
    {
        if ($product->status !== ProductStatus::Active) {
            return;
        }

        $errors = new ProductErrors;
        foreach ($this->gaps->of($product, $context) as $gap) {
            $errors->add($gap->field, $gap->message);
        }
        $errors->throwIfAny();
    }

    /** For the "Make active" button: a 409 with the list. */
    public function checkButton(Product $product, ProductContext $context): void
    {
        $gaps = $this->gaps->of($product, $context);
        if ($gaps !== []) {
            throw CatalogException::productIncomplete($product->name, array_map(fn (ProductGap $gap): array => $gap->toArray(), $gaps));
        }
    }
}
