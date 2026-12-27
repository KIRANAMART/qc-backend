<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Every product customers may see that fits all the words, also when nobody sells it at their place. */
final class MatchProducts
{
    /**
     * Without words, only with a size, every product fits.
     *
     * @param  bool  $starts  the start of a word is enough
     * @return array<string, ProductMatch> by product id
     */
    public function __invoke(SearchTerms $terms, CategoryTree $tree, bool $starts = false): array
    {
        $query = DB::table('catalog.product_search as s')
            ->join('catalog.products as p', 'p.id', '=', 's.product_id')
            ->leftJoin('catalog.brands as b', 'b.id', '=', 'p.brand_id')
            ->where('p.status', 'active')
            ->whereNull('p.deleted_at')
            ->where(fn (Builder $brand) => $brand->whereNull('b.id')->orWhere('b.status', 'active'))
            ->select(['p.id', 'p.category_id', 's.name', 's.brand']);

        if ($terms->parts === []) {
            $query->selectRaw('4 as fit, true as as_typed');
        } else {
            $text = SearchQueryText::for($terms, $starts);
            $phrases = $text->phrases();
            $first = $starts ? $terms->words() : null;
            $query->whereRaw('s.document @@ ?::tsquery', [$text->query()])
                ->selectRaw(<<<'SQL'
                    case when s.name_stems in (select jsonb_array_elements_text(?::jsonb)) then 0
                         when exists (select from jsonb_array_elements_text(?::jsonb) as phrase where starts_with(s.name_stems, phrase || ' '))
                           or starts_with(s.name, ?::text) then 1
                         when s.document @@ ?::tsquery then 2
                         when s.document @@ ?::tsquery then 3
                         else 4 end as fit,
                    s.document @@ ?::tsquery as as_typed
                    SQL, [json_encode($phrases, JSON_THROW_ON_ERROR), json_encode($phrases, JSON_THROW_ON_ERROR), $first,
                    $text->query('A'), $text->query('AB'), $text->query(meanings: false)]);
        }

        $visible = array_flip($tree->visibleIds());
        $matches = [];
        foreach ($query->get() as $row) {
            if (isset($visible[$row->category_id])) {
                $matches[$row->id] = new ProductMatch($row->id, $row->category_id, $row->name, $row->brand, $row->fit, $row->as_typed);
            }
        }

        return $matches;
    }
}
