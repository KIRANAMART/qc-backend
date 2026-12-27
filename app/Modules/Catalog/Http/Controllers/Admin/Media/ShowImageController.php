<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Media;

use App\Modules\Catalog\Application\Media\DescribeImages;
use App\Modules\Catalog\Application\Media\FindImageUses;
use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Http\Resources\ImageDetailResource;

/**
 * @tags Media library
 */
final class ShowImageController
{
    /**
     * Show an image.
     *
     * With every place that uses it, and a 5 minute link to the original for the crop tool. While status is processing, ask
     * again after a few seconds. Same permissions as the list.
     */
    public function __invoke(Image $image, DescribeImages $describe, FindImageUses $uses, ImageFiles $files): ImageDetailResource
    {
        return new ImageDetailResource($describe->one($image), $uses->of($image->id), $files->originalUrl($image));
    }
}
