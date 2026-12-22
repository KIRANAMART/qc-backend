<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Domain\Models\VendorLocationClosure;
use App\Support\OpeningHours\ClosedDays;

/**
 * Makes the running and planned closed days of a location equal to the list of the form. Past ones stay. Two
 * closures never share a day, so the first day tells which saved one is meant.
 */
final class SaveClosedDays
{
    /** @param  list<ClosedDays>  $closures */
    public function __invoke(VendorLocation $location, array $closures): void
    {
        $saved = $location->currentClosures()->get()
            ->keyBy(fn (VendorLocationClosure $closure): string => $closure->starts_on->toDateString());

        foreach ($closures as $closure) {
            $row = $saved->pull($closure->from) ?? new VendorLocationClosure(['location_id' => $location->id]);
            $row->fill(['name' => $closure->name, 'starts_on' => $closure->from, 'ends_on' => $closure->to])->save();
        }

        foreach ($saved as $removed) {
            $removed->delete();
        }

        $location->unsetRelation('currentClosures');
    }
}
