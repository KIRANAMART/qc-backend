<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

/** Sums of the lines of a count. */
final readonly class CountTotals
{
    /**
     * @param  int  $missingPieces  0 or more, like the values
     * @param  int  $withoutValue  lines with a difference that nobody knows the value of
     */
    public function __construct(
        public int $products = 0,
        public int $counted = 0,
        public int $differences = 0,
        public int $missingPieces = 0,
        public int $extraPieces = 0,
        public int $missingPaise = 0,
        public int $extraPaise = 0,
        public int $withoutValue = 0,
    ) {}
}
