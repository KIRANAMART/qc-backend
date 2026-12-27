<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Limits;

use App\Modules\Catalog\Contracts\Masters\NamesCatalogMasters;
use App\Modules\Pricing\Domain\Models\PriceLimit;

/** The default first, then by the name of the category. */
final class ListLimits
{
    public function __construct(private readonly NamesCatalogMasters $names) {}

    /** @return list<array{limit: PriceLimit, category: string|null}> */
    public function __invoke(?PriceLimit $only = null): array
    {
        $limits = $only === null ? PriceLimit::query()->get()->all() : [$only];
        $names = $this->names->categories(array_values(array_filter(array_map(fn (PriceLimit $limit): ?string => $limit->category_id, $limits))));
        $rows = array_map(fn (PriceLimit $limit): array => ['limit' => $limit, 'category' => $names[(string) $limit->category_id] ?? null], $limits);
        usort($rows, fn (array $a, array $b): int => [$a['limit']->category_id !== null, mb_strtolower((string) $a['category'])] <=> [$b['limit']->category_id !== null, mb_strtolower((string) $b['category'])]);

        return $rows;
    }
}
