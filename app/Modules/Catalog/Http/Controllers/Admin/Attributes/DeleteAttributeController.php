<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Attributes;

use App\Modules\Catalog\Application\Attributes\DeleteAttribute;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Http\Response;

/**
 * @tags Attributes
 */
final class DeleteAttributeController
{
    /**
     * Delete an attribute.
     *
     * 409 ATTRIBUTE_IN_USE (with the number) while products use it, ATTRIBUTE_BUILT_IN for a built in one.
     * Needs permission catalog.attributes.delete and the "All cities" scope.
     */
    public function __invoke(CatalogChangeRequest $request, Attribute $attribute, DeleteAttribute $delete): Response
    {
        $delete($attribute);

        return response()->noContent();
    }
}
