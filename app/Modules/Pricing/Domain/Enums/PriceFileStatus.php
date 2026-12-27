<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

/** uploading, checking, checked, running, done. Stopped and failed ones can go on; cancelled = ended before anything was saved. */
enum PriceFileStatus: string
{
    case Uploading = 'uploading';
    case Checking = 'checking';
    case Checked = 'checked';
    case Running = 'running';
    case Done = 'done';
    case Stopped = 'stopped';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /** Is a worker busy with it, or will be soon? */
    public function isWorking(): bool
    {
        return $this === self::Checking || $this === self::Running;
    }
}
