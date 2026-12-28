<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** uploading, checking, checked, saving, saved. A failed one can go on when it was started; cancelled = ended before anything was saved. */
enum StockFileStatus: string
{
    case Uploading = 'uploading';
    case Checking = 'checking';
    case Checked = 'checked';
    /** Also while it waits for another file of the vendor. */
    case Saving = 'saving';
    case Saved = 'saved';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /** Is a worker busy with it, or will be soon? */
    public function isWorking(): bool
    {
        return $this === self::Checking || $this === self::Saving;
    }
}
