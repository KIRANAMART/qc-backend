<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Casts;

use App\Modules\Partners\Domain\Enums\ProductGroup;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * jsonb list of values <-> list of ProductGroup.
 *
 * @implements CastsAttributes<list<ProductGroup>, list<ProductGroup>>
 */
final class ProductGroups implements CastsAttributes
{
    /** @return list<ProductGroup> */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return array_map(ProductGroup::from(...), json_decode((string) ($value ?? '[]'), true, flags: JSON_THROW_ON_ERROR));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return json_encode(array_map(fn (ProductGroup $group): string => $group->value, $value), JSON_THROW_ON_ERROR);
    }
}
