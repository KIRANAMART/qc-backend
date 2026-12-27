<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Media;

use App\Modules\Catalog\Application\Media\DescribeImages;
use App\Modules\Catalog\Application\Media\UpdateImageText;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Http\Requests\Admin\Media\UpdateImageRequest;
use App\Modules\Catalog\Http\Resources\ImageResource;

/**
 * @tags Media library
 */
final class UpdateImageController
{
    /**
     * Change the alt text.
     *
     * 409 IMAGE_VERSION_CONFLICT when someone else changed it since you loaded it. Needs permission catalog.media.edit
     * and the "All cities" scope.
     */
    public function __invoke(UpdateImageRequest $request, Image $image, UpdateImageText $update, DescribeImages $describe): ImageResource
    {
        return new ImageResource($describe->one($update($image, $request->altText(), $request->version())));
    }
}
