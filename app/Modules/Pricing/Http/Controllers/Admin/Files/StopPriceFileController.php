<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Files;

use App\Modules\Pricing\Application\Files\PriceFileAccess;
use App\Modules\Pricing\Application\Files\StopPriceFile;
use App\Modules\Pricing\Http\Resources\PriceFileResource;

/**
 * @tags Price files
 */
final class StopPriceFileController
{
    /**
     * Stop a price file.
     *
     * Before it started it is cancelled. While it runs it stops after a moment: saved prices stay, and start goes on with the
     * rest. 409 PRICE_FILE_WRONG_STATUS when it ended already. Needs permission pricing.price-list.edit.
     */
    public function __invoke(string $price_file, PriceFileAccess $access, StopPriceFile $stop): PriceFileResource
    {
        return new PriceFileResource($stop($access->find($price_file)));
    }
}
