<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;

/** What the vendor answered, in the shape the product form sends, so it can be filled in. */
final class RequestAnswers
{
    /** @return list<array{attribute_id: string, code: string, name: string, value: string|int, display: string}> */
    public static function of(VendorProductRequest $request, ProductContext $context): array
    {
        $rows = [];
        foreach ($context->askedIn($request->category_id) as $attribute) {
            $answer = $attribute->built_in && in_array($attribute->code, VendorProductRequest::ANSWERS, true) ? $request->getAttribute($attribute->code) : null;
            $choice = $attribute->type === AttributeType::Choice ? $attribute->values->firstWhere('code', $answer) : null;
            if ($answer === null || ($attribute->type === AttributeType::Choice && $choice === null)) {
                continue;
            }
            $rows[] = [
                'attribute_id' => $attribute->id,
                'code' => $attribute->code,
                'name' => $attribute->name,
                'value' => $choice->id ?? $answer,
                'display' => $choice->label ?? trim("{$answer} {$attribute->unit}"),
            ];
        }

        return $rows;
    }
}
