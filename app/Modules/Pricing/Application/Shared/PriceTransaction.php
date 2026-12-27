<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Shared;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Every change of a price, rule or limit runs in here, one at a time, so a rule and a price typed in at the same moment
 * never miss each other. Order of locks: listings, then the catalog, then this one, always the last.
 */
final class PriceTransaction
{
    /**
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    public function run(Closure $change): mixed
    {
        return DB::transaction(function () use ($change): mixed {
            DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['pricing.prices']);

            return $change();
        });
    }
}
