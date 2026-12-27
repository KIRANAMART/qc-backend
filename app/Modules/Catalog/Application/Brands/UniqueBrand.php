<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Domain\Models\Brand;
use Illuminate\Validation\ValidationException;

/** A brand name is unique, ignoring case, spaces and dots. Call it inside CatalogTransaction. */
final class UniqueBrand
{
    public function check(string $name, ?string $ignoreId = null): void
    {
        $key = "lower(regexp_replace(%s, '[\\s.]', '', 'g'))";
        $same = Brand::query()
            ->whereRaw(sprintf($key, 'name').' = '.sprintf($key, '?'), [$name])
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();

        if ($same !== null) {
            throw ValidationException::withMessages(['name' => "{$same->name} is already in the list."]);
        }
    }
}
