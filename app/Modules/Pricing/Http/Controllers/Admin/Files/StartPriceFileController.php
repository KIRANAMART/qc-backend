<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Files;

use App\Modules\Pricing\Application\Files\PriceFileAccess;
use App\Modules\Pricing\Application\Files\StartPriceFile;
use App\Modules\Pricing\Http\Requests\Admin\Files\StartPriceFileRequest;
use App\Modules\Pricing\Http\Resources\PriceFileResource;

/**
 * @tags Price files
 */
final class StartPriceFileController
{
    /**
     * Save the checked prices.
     *
     * Or go on after it was stopped or failed. Runs in the background; lines with a problem, and prices that changed after the
     * check, are left out. 409: PRICE_FILE_CHECK_TOO_OLD after 24 hours, PRICE_FILE_NOTHING_TO_DO, PRICE_FILE_NEEDS_CONFIRMATION
     * without confirm_look_again, PRICE_FILE_WRONG_STATUS. Needs permission pricing.price-list.edit.
     */
    public function __invoke(string $price_file, StartPriceFileRequest $request, PriceFileAccess $access, StartPriceFile $start): PriceFileResource
    {
        return new PriceFileResource($start($access->find($price_file), $request->boolean('confirm_look_again'))->refresh());
    }
}
