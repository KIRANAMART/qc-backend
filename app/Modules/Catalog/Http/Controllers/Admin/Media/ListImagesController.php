<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Media;

use App\Modules\Catalog\Application\Media\ListImages;
use App\Modules\Catalog\Http\Requests\Admin\Media\ListImagesRequest;
use App\Modules\Catalog\Http\Resources\ImageResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Media library
 */
final class ListImagesController
{
    /**
     * List images.
     *
     * Newest first, 40 per page (max 100). Search by file name, alt text, product name or SKU; show only used, unused,
     * failed ones or those without alt text. Needs permission catalog.media.view, or a create or edit
     * permission of catalog.products, catalog.categories or catalog.brands to pick images there.
     */
    public function __invoke(ListImagesRequest $request, ListImages $list): AnonymousResourceCollection
    {
        return ImageResource::collection($list($request->filters()));
    }
}
