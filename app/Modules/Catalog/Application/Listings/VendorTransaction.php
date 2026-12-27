<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Changes of the listings and product requests of one vendor run one at a time. So limits hold, nothing is doubled by a
 * double click, and no listing is added at a location that is being removed. Other vendors don't wait.
 */
final class VendorTransaction
{
    /**
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    public function run(string $vendorId, Closure $change): mixed
    {
        return DB::transaction(function () use ($vendorId, $change): mixed {
            $this->lock($vendorId);

            return $change();
        });
    }

    /** Inside a transaction that is open already. Lock a product request first, then the vendor. */
    public function lock(string $vendorId): void
    {
        DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ["catalog.vendor.{$vendorId}"]);
    }
}
