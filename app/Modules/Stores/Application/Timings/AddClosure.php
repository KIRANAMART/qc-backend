<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use App\Modules\Stores\Domain\OpeningHours\OpeningCalendar;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/stores/{id}/closures */
final class AddClosure
{
    public const MAX_PLANNED = 50;

    public function __construct(
        private readonly ClosureRules $rules,
        private readonly ClosureAudit $audit,
    ) {}

    public function __invoke(DarkStore $store, ClosureData $data): StoreClosure
    {
        return DB::transaction(function () use ($store, $data): StoreClosure {
            $store = DarkStore::query()->lockForUpdate()->findOrFail($store->id);

            if ($store->closures()->where('ends_on', '>=', OpeningCalendar::today())->count() >= self::MAX_PLANNED) {
                throw TimingsException::tooManyClosures(self::MAX_PLANNED);
            }

            $this->rules->check($store, $data);

            $closure = new StoreClosure(['store_id' => $store->id, 'name' => $data->name, 'starts_on' => $data->startsOn, 'ends_on' => $data->endsOn]);
            $closure->save();
            $this->audit->record('store.closure_added', $store, $closure, [], ClosureAudit::snapshot($closure));

            return $closure;
        });
    }
}
