<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\OpeningHours;

/** A holiday closure: first and last day (included) as Y-m-d, Indian days. */
final readonly class ClosedDays
{
    public function __construct(
        public string $name,
        public string $from,
        public string $to,
    ) {}

    public function covers(string $day): bool
    {
        return $day >= $this->from && $day <= $this->to;
    }
}
