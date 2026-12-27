<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Attributes;

use App\Modules\Catalog\Application\Attributes\ListAttributes;
use App\Modules\Catalog\Http\Requests\Admin\Attributes\ListAttributesRequest;
use App\Modules\Catalog\Http\Resources\AttributeResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Attributes
 */
final class ListAttributesController
{
    /**
     * List attributes.
     *
     * Built in attributes first, then your own A to Z. No paging. Needs permission catalog.attributes.view.
     */
    public function __invoke(ListAttributesRequest $request, ListAttributes $list): AnonymousResourceCollection
    {
        return AttributeResource::collection($list($request->search(), $request->builtIn()));
    }
}
