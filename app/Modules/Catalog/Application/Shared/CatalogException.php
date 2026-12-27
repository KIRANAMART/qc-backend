<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shared;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Domain\Models\CatalogRecord;

/** Business rule errors of the catalog masters (problem+json codes, doc 07). */
final class CatalogException extends ProblemException
{
    /** @param  string  $what  category, brand, attribute or tax class */
    public static function changedByOthers(string $what, CatalogRecord $record): self
    {
        return new self(409, strtoupper(str_replace(' ', '_', $what)).'_VERSION_CONFLICT',
            ($record->updated_by_name ?? 'Someone else')." updated this {$what}. Reload it and try again.",
            extensions: ['changed_by' => $record->updated_by_name, 'changed_at' => $record->updated_at->toIso8601String()]);
    }

    public static function categoryNotEmpty(string $name, int $subCategories, int $products): self
    {
        return new self(409, 'CATEGORY_NOT_EMPTY', "{$name} still has sub-categories or products. Move or delete them first, or hide the category.",
            extensions: ['sub_categories' => $subCategories, 'products' => $products]);
    }

    public static function categoryHasProducts(string $name, int $products): self
    {
        return new self(409, 'CATEGORY_HAS_PRODUCTS', "{$name} holds products itself. Products sit only at the end of a branch, on level 2 or 3. Move them first.",
            extensions: ['products' => $products]);
    }

    public static function categoryTooDeep(): self
    {
        return new self(409, 'CATEGORY_TOO_DEEP', 'The tree has 3 levels at most: main category, category, sub-category.');
    }

    public static function categoryGroupLocked(int $products): self
    {
        return new self(409, 'CATEGORY_GROUP_LOCKED', 'The product group can\'t change while products are inside: vendors could lose the right to sell them.',
            extensions: ['products' => $products]);
    }

    /** @param  list<string>  $attributes */
    public static function categoryUsedByAttributes(string $name, array $attributes): self
    {
        return new self(409, 'CATEGORY_USED_BY_ATTRIBUTES', "{$name} can't be deleted or put below another category while attributes are used in it: ".implode(', ', $attributes).'. Change their "Used in" first.',
            extensions: ['attributes' => $attributes]);
    }

    public static function orderChanged(): self
    {
        return new self(409, 'CATEGORY_ORDER_CONFLICT', 'Someone else changed this branch. Load the tree again and try once more.');
    }

    /** @param  string  $what  brand, attribute or tax class */
    public static function inUse(string $what, string $name, int $products): self
    {
        return new self(409, strtoupper(str_replace(' ', '_', $what)).'_IN_USE', "Products still use {$name}. Change them first.",
            extensions: ['products' => $products]);
    }

    /** @param  list<array{field: string, message: string}>  $missing */
    public static function productIncomplete(string $name, array $missing): self
    {
        return new self(409, 'PRODUCT_INCOMPLETE', "{$name} can't go on sale yet. ".count($missing).' field(s) are still missing.',
            extensions: ['missing' => $missing]);
    }

    public static function productIsDraft(string $name): self
    {
        return new self(409, 'PRODUCT_IS_DRAFT', "{$name} is a draft, customers don't see it yet.");
    }

    public static function productWasOnSale(string $name): self
    {
        return new self(409, 'PRODUCT_NOT_DRAFT', "{$name} was on sale, so orders may point to it. Hide it instead.");
    }

    public static function attributeBuiltIn(string $name): self
    {
        return new self(409, 'ATTRIBUTE_BUILT_IN', "{$name} is built in. The shop needs it, so it can only be looked at.");
    }

    public static function tooManyAttributes(int $max): self
    {
        return new self(409, 'ATTRIBUTE_LIMIT_REACHED', "There can be {$max} own attributes at most.");
    }

    /** @param  list<string>  $values */
    public static function attributeValuesInUse(array $values): self
    {
        return new self(409, 'ATTRIBUTE_VALUE_IN_USE', 'Products use these values. Rename them instead of removing them: '.implode(', ', $values).'.',
            extensions: ['values' => $values]);
    }
}
