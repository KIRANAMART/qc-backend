<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use RuntimeException;

/** What is wrong with a cell of a stock file. The message is for the vendor. */
final class CellProblem extends RuntimeException
{
    public function __construct(
        public readonly string $column,
        string $message,
    ) {
        parent::__construct($message);
    }
}
