<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Http\Api\ProblemException;
use App\Modules\Pricing\Domain\Models\PriceFile;

/** Business rule errors of price files (docs/pricing.md). */
final class PriceFileException extends ProblemException
{
    /** The file can't be used at all. */
    public static function badFile(string $message): self
    {
        return new self(400, 'VALIDATION_FAILED', 'The request has invalid fields.', extensions: ['errors' => [['field' => 'file', 'message' => $message]]]);
    }

    /** @param  string  $what  "be started" */
    public static function wrongMoment(PriceFile $file, string $what): self
    {
        return new self(409, 'PRICE_FILE_WRONG_STATUS', "{$file->displayNumber()} can't {$what} now. Reload the page.", extensions: ['file_status' => $file->status->value]);
    }

    public static function checkTooOld(): self
    {
        return new self(409, 'PRICE_FILE_CHECK_TOO_OLD', 'The check is more than a day old and prices may have changed. Check the file again.');
    }

    public static function nothingToSave(): self
    {
        return new self(409, 'PRICE_FILE_NOTHING_TO_DO', 'No line of this file changes a price.');
    }

    public static function needsConfirmation(int $rows): self
    {
        return new self(409, 'PRICE_FILE_NEEDS_CONFIRMATION', "{$rows} prices are below cost or far from today's. Look at them, then send confirm_look_again.", extensions: ['look_again' => $rows]);
    }

    public static function noFile(): self
    {
        return new self(404, 'FILE_NOT_AVAILABLE', 'This file is not there. Files are deleted after '.config('pricing.files.keep_file_days').' days.');
    }

    public static function tooLarge(int $rows): self
    {
        return new self(409, 'PRICE_FILE_TOO_LARGE', 'This would be '.number_format($rows).' lines, the limit is '.number_format((int) config('pricing.files.max_rows')).'. Pick one city or category.', extensions: ['rows' => $rows]);
    }
}
