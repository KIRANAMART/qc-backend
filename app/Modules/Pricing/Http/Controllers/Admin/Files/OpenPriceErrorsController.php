<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Files;

use App\Modules\Pricing\Application\Files\PriceFileAccess;
use App\Modules\Pricing\Application\Files\PriceFileException;
use App\Modules\Pricing\Application\Files\PriceFileStorage;
use App\Modules\Pricing\Http\Resources\PriceFileLinkResource;

/**
 * @tags Price files
 */
final class OpenPriceErrorsController
{
    /**
     * Get the error file.
     *
     * A link to a CSV with every line that was left out, as you sent it, with its line number and what to correct. Correct it
     * there and upload that file. 404 FILE_NOT_AVAILABLE when nothing was left out. Needs permission pricing.price-list.edit.
     */
    public function __invoke(string $price_file, PriceFileAccess $access, PriceFileStorage $storage): PriceFileLinkResource
    {
        $file = $access->find($price_file);

        return new PriceFileLinkResource($file->has_error_file
            ? $storage->downloadLink($file, PriceFileStorage::PROBLEMS, pathinfo($file->file_name, PATHINFO_FILENAME).'-to-correct.csv')
            : throw PriceFileException::noFile());
    }
}
