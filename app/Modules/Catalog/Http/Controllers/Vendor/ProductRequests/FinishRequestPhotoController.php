<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorRequests\FinishRequestPhoto;
use App\Modules\Catalog\Http\Resources\Vendor\RequestPhotoUploadResource;

/**
 * @tags My product requests
 */
final class FinishRequestPhotoController
{
    /**
     * Finish a photo upload.
     *
     * Checks what is really inside the file. Send the request within 7 days, then the photo is deleted. Safe to repeat. 400
     * IMAGE_TOO_LARGE, IMAGE_TYPE_NOT_ALLOWED, IMAGE_TOO_SMALL (under 800 x 800 px) or IMAGE_TOO_MANY_PIXELS: ask for a new
     * link. 409 IMAGE_NOT_UPLOADED when nothing arrived. Needs permission listings.manage; 404 for an upload of another
     * vendor.
     */
    public function __invoke(string $upload, CurrentShop $shop, FinishRequestPhoto $finish): RequestPhotoUploadResource
    {
        return new RequestPhotoUploadResource($finish($shop->get(), $upload));
    }
}
