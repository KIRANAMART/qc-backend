<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Stores\Domain\Models\StoreClosure;
use App\Modules\Stores\Domain\OpeningHours\ClosedDays;
use App\Modules\Stores\Domain\OpeningHours\OpeningCalendar;

/** The running and planned closures of a store, for OpeningCalendar. */
final class LoadClosedDays
{
    /** @return list<ClosedDays> */
    public function __invoke(string $storeId): array
    {
        return array_values(StoreClosure::query()
            ->where('store_id', $storeId)
            ->where('ends_on', '>=', OpeningCalendar::today())
            ->orderBy('starts_on')
            ->get()
            ->map(fn (StoreClosure $closure): ClosedDays => new ClosedDays(
                $closure->name, $closure->starts_on->toDateString(), $closure->ends_on->toDateString()))
            ->all());
    }
}
