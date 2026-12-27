<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorRequests\StartRequestPhoto;
use App\Modules\Catalog\Http\Requests\Vendor\ProductRequests\StartRequestPhotoRequest;
use App\Modules\Catalog\Http\Resources\ImageUploadResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags My product requests
 */
final class StartRequestPhotoController
{
    /**
     * Get a link to upload a photo.
     *
     * JPG, PNG or WebP, up to 10 MB. Then PUT the file to the url and call uploads/{upload}/complete. The link works for 5
     * minutes. Up to 200 photos an hour. Needs permission listings.manage.
     *
     * @status 201
     */
    public function __invoke(StartRequestPhotoRequest $request, CurrentShop $shop, StartRequestPhoto $start): JsonResponse
    {
        $link = $start($shop->get(), (string) $request->validated('file_name'), (string) $request->validated('content_type'));

        return (new ImageUploadResource($link))->response()->setStatusCode(201);
    }
}
