<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Media;

use App\Modules\Catalog\Application\Media\DescribeImages;
use App\Modules\Catalog\Application\Media\ReplaceImage;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Http\Requests\Admin\Media\ReplaceImageRequest;
use App\Modules\Catalog\Http\Resources\ImageResource;

/**
 * @tags Media library
 */
final class ReplaceImageController
{
    /**
     * Replace an image.
     *
     * Puts another uploaded file in its place, everywhere it is used; alt text stays, the crop is removed. Start and send
     * an upload first, then give its id here instead of completing it. The same 400 codes as finishing an upload, 409
     * IMAGE_VERSION_CONFLICT when someone else changed it. Needs permission catalog.media.edit and the "All cities" scope.
     */
    public function __invoke(ReplaceImageRequest $request, Image $image, ReplaceImage $replace, DescribeImages $describe): ImageResource
    {
        return new ImageResource($describe->one($replace($image, $request->uploadId(), $request->version())));
    }
}
