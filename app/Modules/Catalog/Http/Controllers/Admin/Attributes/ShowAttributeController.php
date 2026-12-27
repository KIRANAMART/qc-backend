<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Attributes;

use App\Modules\Catalog\Application\Attributes\DescribeAttributes;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Http\Resources\AttributeResource;

/**
 * @tags Attributes
 */
final class ShowAttributeController
{
    /**
     * Show an attribute.
     *
     * Needs permission catalog.attributes.view.
     */
    public function __invoke(Attribute $attribute, DescribeAttributes $describe): AttributeResource
    {
        return new AttributeResource($describe->one($attribute));
    }
}
