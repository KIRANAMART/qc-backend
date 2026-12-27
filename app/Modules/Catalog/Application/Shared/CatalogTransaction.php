<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shared;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Every change of a catalog master runs in here, one at a time. Staff change them rarely, and the rules look at
 * more than one row (depth of a branch, names next to each other, attributes of a category), so one lock is
 * simpler and safer than many row locks. Reads never wait.
 *
 * KAN-369: saving a product must take the same lock (shared), else a category could be deleted under it.
 */
final class CatalogTransaction
{
    public const LOCK = 'catalog.masters';

    /**
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    public function run(Closure $change): mixed
    {
        return DB::transaction(function () use ($change): mixed {
            DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', [self::LOCK]);

            return $change();
        });
    }
}
