<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\OpeningHours\OpeningCalendar;

/** GET /admin/v1/stores/{id}/timings: hours, closures that are not over, and what they mean right now. */
final class ShowTimings
{
    public function __construct(private readonly LoadClosedDays $closedDays) {}

    public function __invoke(DarkStore $store): TimingsView
    {
        $timings = $store->timings()->first();

        return new TimingsView(
            store: $store,
            timings: $timings,
            closures: array_values($store->closures()->where('ends_on', '>=', OpeningCalendar::today())->get()->all()),
            now: $timings === null ? null : (new OpeningCalendar($timings->week, ($this->closedDays)($store->id)))->at(now()),
        );
    }
}
