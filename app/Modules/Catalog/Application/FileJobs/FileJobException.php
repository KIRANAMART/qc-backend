<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Domain\Models\FileJob;

/** Business rule errors of imports and exports (docs/catalog-files.md). */
final class FileJobException extends ProblemException
{
    /** The file can't be used at all. */
    public static function badFile(string $message): self
    {
        return new self(400, 'VALIDATION_FAILED', 'The request has invalid fields.', extensions: ['errors' => [['field' => 'file', 'message' => $message]]]);
    }

    /** @param  string  $what  "be started" */
    public static function wrongMoment(FileJob $job, string $what): self
    {
        return new self(409, 'FILE_JOB_WRONG_STATUS', "{$job->displayNumber()} can't {$what} now. Reload the page.", extensions: ['job_status' => $job->status->value]);
    }

    public static function checkTooOld(): self
    {
        return new self(409, 'IMPORT_CHECK_TOO_OLD', 'The check is more than a day old and the catalog may have changed. Check the file again.');
    }

    public static function nothingToImport(): self
    {
        return new self(409, 'IMPORT_NOTHING_TO_DO', 'No line of this file can be imported. Correct the file and send it again.');
    }

    public static function noFile(): self
    {
        return new self(404, 'FILE_NOT_AVAILABLE', 'This file is not there. Files are deleted after '.config('catalog.files.keep_file_days').' days.');
    }

    public static function tooManyRows(int $rows): self
    {
        return new self(409, 'EXPORT_TOO_LARGE', 'This would be '.number_format($rows).' lines, the limit is '.number_format((int) config('catalog.files.max_export_rows')).'. Pick a category or brand.', extensions: ['rows' => $rows]);
    }
}
