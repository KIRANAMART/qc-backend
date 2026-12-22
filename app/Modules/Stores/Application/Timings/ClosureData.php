<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

/** The checked fields of the closure form. Days are Y-m-d, Indian days, the last one included. */
final readonly class ClosureData
{
    public function __construct(
        public string $name,
        public string $startsOn,
        public string $endsOn,
    ) {}
}
