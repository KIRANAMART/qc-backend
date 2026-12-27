<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Media;

use App\Modules\Catalog\Application\Media\DeleteImage;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Http\Response;

/**
 * @tags Media library
 */
final class DeleteImageController
{
    /**
     * Delete an image.
     *
     * Its files are removed for good. 409 IMAGE_IN_USE (with used_by) while something shows it.
     * Needs permission catalog.media.delete and the "All cities" scope.
     */
    public function __invoke(CatalogChangeRequest $request, Image $image, DeleteImage $delete): Response
    {
        $delete($image);

        return response()->noContent();
    }
}
