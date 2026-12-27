<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Media;

use App\Modules\Catalog\Application\Media\DescribeImages;
use App\Modules\Catalog\Application\Media\FinishImageUpload;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use App\Modules\Catalog\Http\Resources\ImageResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Media library
 */
final class FinishImageUploadController
{
    /**
     * Finish an upload.
     *
     * Checks what is really inside the file and adds it to the library with status processing; the shop sizes follow in a
     * few seconds. The same file again gives the image that is there already, with 200 and meta.already_in_library true.
     * 400 IMAGE_TOO_LARGE, IMAGE_TYPE_NOT_ALLOWED, IMAGE_TOO_SMALL or IMAGE_TOO_MANY_PIXELS: the file is deleted, ask for a
     * new link. 409 IMAGE_NOT_UPLOADED when nothing arrived. 404 for an upload of someone else.
     * Same permissions as starting an upload.
     *
     * @response array{data: ImageResource, meta: array{already_in_library: bool}}
     */
    public function __invoke(CatalogChangeRequest $request, string $upload, FinishImageUpload $finish, DescribeImages $describe): JsonResponse
    {
        $finished = $finish($upload);

        return (new ImageResource($describe->one($finished->image)))
            ->additional(['meta' => ['already_in_library' => $finished->alreadyInLibrary]])
            ->response()
            ->setStatusCode($finished->alreadyInLibrary ? 200 : 201);
    }
}
