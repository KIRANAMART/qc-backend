<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/**
 * Import: uploading, checking, checked, running, done. Export: running, done.
 */
enum FileJobStatus: string
{
    /** The browser sends the file. */
    case Uploading = 'uploading';
    case Checking = 'checking';
    /** Staff look at the result and start the import, or not. */
    case Checked = 'checked';
    case Running = 'running';
    case Done = 'done';
    /** Staff stopped a running import. What was saved stays; it can go on. */
    case Stopped = 'stopped';
    /** Staff gave it up before anything was saved. */
    case Cancelled = 'cancelled';
    /** Something went wrong on our side. */
    case Failed = 'failed';

    /** Is a worker busy with it, or about to be? */
    public function isWorking(): bool
    {
        return $this === self::Checking || $this === self::Running;
    }
}
