<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Files;

use App\Modules\Pricing\Application\Files\PriceFileAccess;
use App\Modules\Pricing\Http\Resources\PriceFileResource;

/**
 * @tags Price files
 */
final class ShowPriceFileController
{
    /**
     * Show a price file.
     *
     * By id or number (PF-000031): its result, or how far it is. Needs permission pricing.price-list.edit.
     */
    public function __invoke(string $price_file, PriceFileAccess $access): PriceFileResource
    {
        return new PriceFileResource($access->find($price_file));
    }
}
