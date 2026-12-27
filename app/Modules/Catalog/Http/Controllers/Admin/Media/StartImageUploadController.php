<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Media;

use App\Modules\Catalog\Application\Media\StartImageUpload;
use App\Modules\Catalog\Http\Requests\Admin\Media\StartImageUploadRequest;
use App\Modules\Catalog\Http\Resources\ImageUploadResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Media library
 */
final class StartImageUploadController
{
    /**
     * Get a link to upload an image.
     *
     * JPG, PNG or WebP, up to 10 MB. Then PUT the file to the url and call uploads/{upload}/complete (or replace an image
     * with it). The link works for 5 minutes; after that ask for a new one. Needs a create or edit permission of
     * catalog.media, catalog.products, catalog.categories or catalog.brands, and the "All cities" scope.
     *
     * @status 201
     */
    public function __invoke(StartImageUploadRequest $request, StartImageUpload $start): JsonResponse
    {
        $link = $start((string) $request->validated('file_name'), (string) $request->validated('content_type'), $request->usedFor());

        return (new ImageUploadResource($link))->response()->setStatusCode(201);
    }
}
