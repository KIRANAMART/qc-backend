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
final class OpenPriceFileController
{
    /**
     * Get the file itself.
     *
     * A link to the file as it was sent. 404 FILE_NOT_AVAILABLE after 30 days. Needs permission pricing.price-list.edit.
     */
    public function __invoke(string $price_file, PriceFileAccess $access, PriceFileStorage $storage): PriceFileLinkResource
    {
        $file = $access->find($price_file);

        return new PriceFileLinkResource($file->has_file ? $storage->downloadLink($file, PriceFileStorage::FILE, $file->file_name) : throw PriceFileException::noFile());
    }
}
