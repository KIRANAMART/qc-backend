<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

/** The city a place belongs to. */
final readonly class NearestCity
{
    public function __construct(
        public string $id,
        public string $name,
        /** "2027-01"; only for a city that is coming soon and has a launch date that is not past. */
        public ?string $expectedLaunchMonth = null,
    ) {}
}
