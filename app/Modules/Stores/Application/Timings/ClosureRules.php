<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/** Closures of one store may not share a day. Call it with the store row locked. */
final class ClosureRules
{
    /** @param  StoreClosure|null  $saved  the closure that is edited */
    public function check(DarkStore $store, ClosureData $data, ?StoreClosure $saved = null): void
    {
        $other = $store->closures()
            ->where('starts_on', '<=', $data->endsOn)
            ->where('ends_on', '>=', $data->startsOn)
            ->when($saved !== null, fn ($query) => $query->whereKeyNot($saved?->id))
            ->first();

        if ($other !== null) {
            throw ValidationException::withMessages([
                'starts_on' => "These days overlap {$other->name}, ".self::days($other).'. Change the days, or edit that closure.',
            ]);
        }
    }

    /** "26 Jan 2027" or "30 Mar 2027 to 1 Apr 2027" */
    private static function days(StoreClosure $closure): string
    {
        $from = CarbonImmutable::instance($closure->starts_on)->format('j M Y');
        $to = CarbonImmutable::instance($closure->ends_on)->format('j M Y');

        return $from === $to ? $from : "{$from} to {$to}";
    }
}
