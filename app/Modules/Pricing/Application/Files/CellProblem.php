<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use RuntimeException;

/** What is wrong with a cell of a price file. The message is for staff. */
final class CellProblem extends RuntimeException
{
    public function __construct(
        public readonly string $column,
        string $message,
    ) {
        parent::__construct($message);
    }
}
