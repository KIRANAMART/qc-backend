<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** What staff decided about one file. A new file from the vendor starts at to_check again. */
enum DocumentMark: string
{
    case ToCheck = 'to_check';
    case Ok = 'ok';
    case NeedsChange = 'needs_change';
}
