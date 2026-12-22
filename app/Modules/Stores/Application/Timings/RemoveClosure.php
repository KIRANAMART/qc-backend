<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use App\Modules\Stores\Domain\OpeningHours\OpeningCalendar;
use Illuminate\Support\Facades\DB;

/**
 * DELETE /admin/v1/stores/{id}/closures/{id}: a planned closure goes away, a running one ends now. The
 * audit log keeps it. One that is over stays as it was.
 */
final class RemoveClosure
{
    public function __construct(private readonly ClosureAudit $audit) {}

    public function __invoke(DarkStore $store, StoreClosure $closure): void
    {
        DB::transaction(function () use ($store, $closure): void {
            $store = DarkStore::query()->lockForUpdate()->findOrFail($store->id);
            $closure = $store->closures()->findOrFail($closure->id);

            if ($closure->ends_on->toDateString() < OpeningCalendar::today()) {
                throw TimingsException::closureIsOver();
            }

            $closure->delete();
            $this->audit->record('store.closure_removed', $store, $closure, ClosureAudit::snapshot($closure), []);
        });
    }
}
