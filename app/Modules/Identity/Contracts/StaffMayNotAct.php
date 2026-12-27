<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use RuntimeException;

/** The staff member who started a job can't do it any more. */
final class StaffMayNotAct extends RuntimeException {}
