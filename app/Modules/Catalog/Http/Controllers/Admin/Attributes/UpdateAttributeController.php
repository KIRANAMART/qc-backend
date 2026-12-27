<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Attributes;

use App\Modules\Catalog\Application\Attributes\DescribeAttributes;
use App\Modules\Catalog\Application\Attributes\UpdateAttribute;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Http\Requests\Admin\Attributes\UpdateAttributeRequest;
use App\Modules\Catalog\Http\Resources\AttributeResource;

/**
 * @tags Attributes
 */
final class UpdateAttributeController
{
    /**
     * Update an attribute.
     *
     * All fields of the edit panel; type and belongs_to never change. 409 ATTRIBUTE_BUILT_IN, ATTRIBUTE_VALUE_IN_USE (a
     * removed value that products use) or ATTRIBUTE_VERSION_CONFLICT. Needs permission catalog.attributes.edit and the
     * "All cities" scope.
     */
    public function __invoke(UpdateAttributeRequest $request, Attribute $attribute, UpdateAttribute $update, DescribeAttributes $describe): AttributeResource
    {
        return new AttributeResource($describe->one($update($attribute, $request->attributeData(), $request->version())));
    }
}
