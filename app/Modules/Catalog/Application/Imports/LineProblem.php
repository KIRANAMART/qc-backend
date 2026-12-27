<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

/** What is wrong in one cell, for the list and the error file. */
final readonly class LineProblem
{
    public function __construct(
        public int $line,
        /** Empty = the whole line. */
        public string $column,
        public string $value,
        public string $message,
    ) {}
}
