<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Where one product of an import file stands. */
enum ImportProductStatus: string
{
    /** Not checked yet. */
    case Waiting = 'waiting';
    /** Fine, not saved yet. */
    case Checked = 'checked';
    /** The file says the same as the catalog. */
    case Unchanged = 'unchanged';
    /** It has a problem, so none of its lines is saved. */
    case LeftOut = 'left_out';
    case Saved = 'saved';
}
