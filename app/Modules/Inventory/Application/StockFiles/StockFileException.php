<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Http\Api\ProblemException;
use App\Modules\Inventory\Domain\Models\StockFile;

/** Business rule errors of stock files (docs/vendor-stock.md). */
final class StockFileException extends ProblemException
{
    /** The file can't be used at all. */
    public static function badFile(string $message): self
    {
        return new self(400, 'VALIDATION_FAILED', 'The request has invalid fields.', extensions: ['errors' => [['field' => 'file', 'message' => $message]]]);
    }

    /** @param  string  $what  "be saved" */
    public static function wrongMoment(StockFile $file, string $what): self
    {
        return new self(409, 'STOCK_FILE_WRONG_STATUS', "{$file->displayNumber()} can't {$what} now. Reload the page.", extensions: ['file_status' => $file->status->value]);
    }

    public static function checkTooOld(): self
    {
        return new self(409, 'STOCK_FILE_CHECK_TOO_OLD', 'The check is more than an hour old and the stock may have changed. Check the file again.');
    }

    public static function nothingToSave(): self
    {
        return new self(409, 'STOCK_FILE_NOTHING_TO_DO', 'No row of this file changes anything.');
    }

    public static function needsConfirmation(int $rows): self
    {
        return new self(409, 'STOCK_FILE_NEEDS_CONFIRMATION', ($rows === 1 ? '1 row changed' : "{$rows} rows changed").' since the download or go up by a lot. Look at them, then send confirm_look_again.', extensions: ['look_again' => $rows]);
    }

    public static function noFile(): self
    {
        return new self(404, 'FILE_NOT_AVAILABLE', 'This file is not there. Files are deleted after '.config('inventory.vendor_stock.files.keep_file_days').' days.');
    }

    public static function tooLarge(int $rows): self
    {
        return new self(409, 'STOCK_FILE_TOO_LARGE', 'This would be '.number_format($rows).' rows, the limit is '.number_format((int) config('inventory.vendor_stock.files.max_rows')).'. Pick a category.', extensions: ['rows' => $rows]);
    }
}
