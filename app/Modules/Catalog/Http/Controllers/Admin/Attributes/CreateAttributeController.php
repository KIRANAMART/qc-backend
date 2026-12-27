<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Attributes;

use App\Modules\Catalog\Application\Attributes\CreateAttribute;
use App\Modules\Catalog\Application\Attributes\DescribeAttributes;
use App\Modules\Catalog\Http\Requests\Admin\Attributes\CreateAttributeRequest;
use App\Modules\Catalog\Http\Resources\AttributeResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Attributes
 */
final class CreateAttributeController
{
    /**
     * Create an attribute.
     *
     * 409 ATTRIBUTE_LIMIT_REACHED at 30 own attributes. Needs permission catalog.attributes.create and the "All cities" scope.
     *
     * @status 201
     */
    public function __invoke(CreateAttributeRequest $request, CreateAttribute $create, DescribeAttributes $describe): JsonResponse
    {
        return (new AttributeResource($describe->one($create($request->attributeData()))))
            ->response()
            ->setStatusCode(201);
    }
}
