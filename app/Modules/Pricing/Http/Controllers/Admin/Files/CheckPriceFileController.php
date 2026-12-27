<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Files;

use App\Modules\Pricing\Application\Files\CheckPriceFile;
use App\Modules\Pricing\Application\Files\PriceFileAccess;
use App\Modules\Pricing\Http\Resources\PriceFileResource;

/**
 * @tags Price files
 */
final class CheckPriceFileController
{
    /**
     * Check a price file.
     *
     * After the upload, or again later. Nothing is saved yet. A file we can't use gives 400 at once; the lines are checked in the
     * background, so ask for the file until its status is checked. 409 PRICE_FILE_WRONG_STATUS when it started already. Needs
     * permission pricing.price-list.edit.
     */
    public function __invoke(string $price_file, PriceFileAccess $access, CheckPriceFile $check): PriceFileResource
    {
        return new PriceFileResource($check($access->find($price_file))->refresh());
    }
}
