<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Domain\Models\Brand;

/** Brands by a name somebody typed: ignores case, spaces and dots, like UniqueBrand. */
final class FindBrandsByName
{
    /**
     * With one lookup for a whole page or file.
     *
     * @param  array<string|null>  $names
     * @return array<string, Brand> key() of the name => brand
     */
    public function __invoke(array $names): array
    {
        $keys = array_values(array_unique(array_map(self::key(...), array_filter($names, fn (?string $name): bool => $name !== null))));

        return $keys === [] ? [] : Brand::query()
            ->whereIn(Brand::query()->raw("lower(regexp_replace(name, '[\\s.]', '', 'g'))"), $keys)
            ->get()->keyBy(fn (Brand $brand): string => self::key($brand->name))->all();
    }

    public static function key(string $name): string
    {
        return mb_strtolower((string) preg_replace('/[\s.]/u', '', $name));
    }
}
