<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Cities;

/** What other modules may know about a city. */
final readonly class CitySummary
{
    public function __construct(
        public string $id,
        public string $name,
        public string $state,
        /** First two digits of every GSTIN of that state, e.g. 29 for Karnataka. */
        public string $gstStateCode,
    ) {}
}
