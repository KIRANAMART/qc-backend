<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Domain\Models\Attribute;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/catalog/attributes: built in ones first, then your own A to Z. No paging, there are 35 at most. */
final class ListAttributes
{
    public function __construct(private readonly DescribeAttributes $describe) {}

    /** @return list<AttributeView> */
    public function __invoke(?string $search, ?bool $builtIn): array
    {
        return $this->describe->many(Attribute::query()
            ->when($search !== null, fn (Builder $query) => $query
                ->whereRaw('lower(name) like ?', ['%'.addcslashes(mb_strtolower((string) $search), '%_\\').'%']))
            ->when($builtIn !== null, fn (Builder $query) => $query->where('built_in', $builtIn))
            ->orderByDesc('built_in')
            // The built in ones were added in the order of the screen.
            ->orderByRaw('case when built_in then id end')
            ->orderByRaw('lower(name)')
            ->get());
    }
}
