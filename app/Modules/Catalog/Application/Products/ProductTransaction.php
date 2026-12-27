<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Every change of a product runs in here, one at a time, so names, SKUs and barcodes stay unique with a clear
 * message. It also shares the lock of the catalog masters: no category, brand, tax class, attribute or image can be
 * changed or deleted under a product that is being saved.
 */
final class ProductTransaction
{
    private const LOCK = 'catalog.products';

    /**
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    public function run(Closure $change): mixed
    {
        return DB::transaction(function () use ($change): mixed {
            // Always in this order.
            DB::statement('select pg_advisory_xact_lock_shared(hashtextextended(?, 0))', [CatalogTransaction::LOCK]);
            DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', [self::LOCK]);

            return $change();
        });
    }
}
