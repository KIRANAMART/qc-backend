<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\OpeningHours;

use Carbon\CarbonImmutable;

/** Is a store inside its hours at one moment, and when does that change. Times are Indian time. */
final readonly class OpeningState
{
    public function __construct(
        public bool $open,
        /** Open now: when it stops. Null when it runs 24 hours without a break in the next days. */
        public ?CarbonImmutable $closesAt = null,
        /** Closed now: when it takes orders again. */
        public ?CarbonImmutable $opensAt = null,
        /** The holiday closure of today. */
        public ?string $closureName = null,
    ) {}
}
