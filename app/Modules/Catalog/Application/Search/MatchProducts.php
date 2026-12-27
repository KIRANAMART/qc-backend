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
            ->select(['p.id', 'p.category_id', 'p.name as full_name', 's.name_stems', 's.brand']);

        $phrases = [];
        if ($terms->parts === []) {
            $query->selectRaw('6 as fit, true as as_typed');
        } else {
            $text = SearchQueryText::for($terms, $starts);
            $phrases = $text->phrases();
            $first = $starts ? $terms->words() : null;
            $query->whereRaw('s.document @@ ?::tsquery', [$text->query()])
                ->selectRaw(<<<'SQL'
                    case when s.name_stems in (select jsonb_array_elements_text(?::jsonb)) then 0
                         when exists (select from jsonb_array_elements_text(?::jsonb) as phrase where starts_with(s.name_stems, phrase || ' '))
                           or starts_with(s.name, ?::text) then case when s.document @@ ?::tsquery then 1 else 3 end
                         when s.document @@ ?::tsquery then case when s.document @@ ?::tsquery then 2 else 4 end
                         when s.document @@ ?::tsquery then 5
                         else 6 end as fit,
                    s.document @@ ?::tsquery as as_typed
                    SQL, [json_encode($phrases, JSON_THROW_ON_ERROR), json_encode($phrases, JSON_THROW_ON_ERROR), $first, $text->anyInCategory(),
                    $text->query('A'), $text->anyInCategory(), $text->query('AB'), $text->query(meanings: false)]);
        }

        $visible = array_flip($tree->visibleIds());
        $matches = [];
        foreach ($query->get() as $row) {
            if (isset($visible[$row->category_id])) {
                $names = $this->names($row->full_name);
                $isTitle = $this->isTitle($row->name_stems, $names, $phrases);
                $matches[$row->id] = new ProductMatch($row->id, $row->category_id, array_column($names, 0), $row->brand, $isTitle ? 0 : $row->fit, $row->as_typed);
            }
        }

        return $matches;
    }

    /**
     * "Rice, broken (tibar)" => rice, broken, tibar. Each with true when it names the product: the first one and those in brackets.
     *
     * @return list<array{string, bool}>
     */
    private function names(string $fullName): array
    {
        $names = [];
        $before = '(';
        foreach (preg_split('/([,()])/', $fullName, flags: PREG_SPLIT_DELIM_CAPTURE) ?: [] as $index => $part) {
            if ($index % 2 === 1) {
                $before = $part;
            } elseif (($plain = SearchText::plain($part)) !== '') {
                $names[] = [$plain, $before === '('];
            }
        }

        return $names;
    }

    /**
     * The words are all the product is, and the rest of its name only says which one: "Banana, robusta", "Lady finger (bhindi)".
     *
     * @param  list<array{string, bool}>  $names
     * @param  list<string>  $phrases
     */
    private function isTitle(string $nameStems, array $names, array $phrases): bool
    {
        // The stems have as many words as the name, so a part of the name is the same part of them.
        $stems = explode(' ', $nameStems);
        foreach ($names as [$name, $isTitle]) {
            $words = array_splice($stems, 0, substr_count($name, ' ') + 1);
            if ($isTitle && in_array(implode(' ', $words), $phrases, true)) {
                return true;
            }
        }

        return false;
    }
}
