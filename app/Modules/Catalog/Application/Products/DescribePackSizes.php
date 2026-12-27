<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\ProductAnswer;

/** What tells pack sizes of the same size apart: "Kesar", "Kesar, Sugar free". Vendors and customers read it next to the size. */
final class DescribePackSizes
{
    /**
     * @param  list<string>  $variantIds
     * @return array<string, string> pack size id => text; without answers it is left out
     */
    public function details(array $variantIds): array
    {
        $answers = $variantIds === [] ? collect() : ProductAnswer::query()->whereIn('variant_id', $variantIds)->orderBy('id')->get();
        $attributes = Attribute::query()->with('values')->findMany($answers->pluck('attribute_id')->unique()->values())->keyBy('id');

        $texts = [];
        foreach ($answers as $answer) {
            $attribute = $attributes->get($answer->attribute_id);
            $text = $attribute?->describe($answer) ?? '';
            if ($text !== '') {
                // "Yes" alone says nothing.
                $texts[(string) $answer->variant_id][] = $answer->boolean === null ? $text : "{$attribute->name}: {$text}";
            }
        }

        return array_map(fn (array $parts): string => implode(', ', $parts), $texts);
    }
}
