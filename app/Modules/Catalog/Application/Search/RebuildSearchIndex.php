<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Products\ProductTransaction;
use App\Modules\Catalog\Domain\Models\Product;

/** Indexes every product again, 500 at a time, so editors never wait long. Search keeps working meanwhile. */
final class RebuildSearchIndex
{
    public function __construct(
        private readonly IndexProducts $index,
        private readonly ProductTransaction $transaction,
    ) {}

    /** @return int products looked at */
    public function __invoke(): int
    {
        $count = 0;
        Product::withTrashed()->select('id')->chunkById(500, function ($products) use (&$count): void {
            $ids = array_values($products->map(fn (Product $product): string => $product->id)->all());
            $this->transaction->run(fn () => ($this->index)($ids));
            $count += count($ids);
        });

        return $count;
    }
}
