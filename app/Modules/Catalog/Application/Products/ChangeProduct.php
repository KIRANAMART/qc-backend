<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Product;
use Closure;

/** What every change of a saved product has in common: version check, audit entry and event, only if it changed. */
final class ChangeProduct
{
    public function __construct(
        private readonly ProductTransaction $transaction,
        private readonly LoadProductContext $context,
        private readonly SaveRecord $record,
        private readonly ProductAudit $audit,
        private readonly RecordProductChange $events,
    ) {}

    /**
     * @param  int  $version  the version the editor loaded
     * @param  Closure(Product, ProductContext): void  $change
     */
    public function run(Product $product, int $version, string $action, Closure $change): Product
    {
        return $this->transaction->run(function () use ($product, $version, $action, $change): Product {
            $product = Product::query()->findOrFail($product->id);
            if ($product->version !== $version) {
                throw CatalogException::changedByOthers('product', $product);
            }

            $context = ($this->context)();
            $before = ProductAudit::snapshot($product, $context);
            $change($product, $context);
            $after = ProductAudit::snapshot($product, $context);

            if ($after !== $before) {
                $this->record->save($product);
                $this->audit->record($action, $product, $before, $after);
                $this->events->updated($product, array_keys(array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH)));
            }

            return $product;
        });
    }
}
