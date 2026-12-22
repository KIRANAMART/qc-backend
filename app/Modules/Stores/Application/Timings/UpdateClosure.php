<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use App\Modules\Stores\Domain\OpeningHours\OpeningCalendar;
use Illuminate\Support\Facades\DB;

/** PATCH /admin/v1/stores/{id}/closures/{id}: name and days, while it is planned or running. */
final class UpdateClosure
{
    public function __construct(
        private readonly ClosureRules $rules,
        private readonly ClosureAudit $audit,
    ) {}

    public function __invoke(DarkStore $store, StoreClosure $closure, ClosureData $data, int $version): StoreClosure
    {
        return DB::transaction(function () use ($store, $closure, $data, $version): StoreClosure {
            $store = DarkStore::query()->lockForUpdate()->findOrFail($store->id);
            $closure = $store->closures()->findOrFail($closure->id);

            if ($closure->version !== $version) {
                throw TimingsException::closureChangedByOthers();
            }

            if ($closure->ends_on->toDateString() < OpeningCalendar::today()) {
                throw TimingsException::closureIsOver();
            }

            $this->rules->check($store, $data, $closure);

            $before = ClosureAudit::snapshot($closure);
            $closure->fill(['name' => $data->name, 'starts_on' => $data->startsOn, 'ends_on' => $data->endsOn]);

            if (ClosureAudit::snapshot($closure) === $before) {
                return $closure;
            }

            $closure->version++;
            $closure->save();
            $this->audit->record('store.closure_updated', $store, $closure, $before, ClosureAudit::snapshot($closure));

            return $closure;
        });
    }
}
