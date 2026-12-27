<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Validation\ValidationException;

/** Rules that need the database. Call it inside CatalogTransaction. */
final class AttributeRules
{
    public function check(AttributeData $data, ?Attribute $saved = null): void
    {
        $sameName = Attribute::query()
            ->whereRaw('lower(name) = lower(?)', [$data->name])
            ->when($saved !== null, fn ($query) => $query->whereKeyNot($saved?->id))
            ->first();

        $mainCategories = Category::query()->whereKey($data->categoryIds)->whereNull('parent_id')->count();
        $unknown = array_diff(array_filter(array_column($data->values, 'id')), $saved === null ? [] : $saved->values->modelKeys());

        $errors = array_filter([
            'name' => $sameName === null ? null : "There is already an attribute called {$sameName->name}.",
            'category_ids' => $mainCategories === count($data->categoryIds) ? null : 'Pick main categories that still exist.',
            'values' => $unknown === [] ? null : 'A value does not belong to this attribute. Reload it and try again.',
        ]);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
