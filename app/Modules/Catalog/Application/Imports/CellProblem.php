<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use RuntimeException;

/** What is written in a cell makes no sense. The message is for staff. */
final class CellProblem extends RuntimeException {}
