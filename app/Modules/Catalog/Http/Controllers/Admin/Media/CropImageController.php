<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Media;

use App\Modules\Catalog\Application\Media\CropImage;
use App\Modules\Catalog\Application\Media\DescribeImages;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Http\Requests\Admin\Media\CropImageRequest;
use App\Modules\Catalog\Http\Resources\ImageResource;

/**
 * @tags Media library
 */
final class CropImageController
{
    /**
     * Crop or turn an image.
     *
     * Always from the original, so it can be undone. Everything that uses the image shows the new picture once it is ready.
     * 409 IMAGE_VERSION_CONFLICT when someone else changed it, IMAGE_UNREADABLE for a broken file. Needs permission
     * catalog.media.edit, or catalog.products.create or edit, and the "All cities" scope.
     */
    public function __invoke(CropImageRequest $request, Image $image, CropImage $crop, DescribeImages $describe): ImageResource
    {
        return new ImageResource($describe->one($crop($image, $request->crop(), $request->version())));
    }
}
