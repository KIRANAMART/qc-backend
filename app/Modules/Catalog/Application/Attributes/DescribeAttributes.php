<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Domain\Models\Attribute;
use Illuminate\Database\Eloquent\Collection;

/** Adds values, categories and the numbers of products, with one lookup each for the whole list. */
final class DescribeAttributes
{
    public function __construct(private readonly CountsProducts $products) {}

    public function one(Attribute $attribute): AttributeView
    {
        $view = $this->many(new Collection([$attribute]))[0];

        return new AttributeView($view->attribute, $view->products, $view->productsPerValue, $this->products->withoutAnswer($attribute->id));
    }

    /**
     * @param  Collection<int, Attribute>  $attributes
     * @return list<AttributeView>
     */
    public function many(Collection $attributes): array
    {
        $attributes->load(['values', 'categories']);
        $products = $this->products->forAttributes($attributes->map(fn (Attribute $attribute): string => $attribute->id)->values()->all());
        $perValue = $this->products->forAttributeValues($attributes->flatMap(fn (Attribute $attribute): array => $attribute->values->modelKeys())->values()->all());

        return $attributes->toBase()
            ->map(fn (Attribute $attribute): AttributeView => new AttributeView($attribute, $products[$attribute->id] ?? 0, $perValue))
            ->values()->all();
    }
}
