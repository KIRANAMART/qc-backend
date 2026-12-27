<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Settings;

use Closure;
use Illuminate\Support\Facades\DB;

/** Changes of fees, commission and cash on delivery run one at a time, so two people never overwrite each other. There are few. */
final class SettingTransaction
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
            DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['pricing.settings']);

            return $change();
        });
    }
}
