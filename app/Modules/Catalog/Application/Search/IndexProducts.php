<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use Illuminate\Support\Facades\DB;

/**
 * Writes the search rows of these products again, and removes them for products that are not active. Call it inside the
 * transaction of the change, so search and catalog never differ.
 */
final class IndexProducts
{
    private const AT_ONCE = 500;

    /** @param  list<string>  $productIds */
    public function __invoke(array $productIds): void
    {
        foreach (array_chunk($productIds, self::AT_ONCE) as $ids) {
            $this->write($ids);
        }
    }

    /** @param  list<string>  $ids */
    private function write(array $ids): void
    {
        $products = DB::table('catalog.products as p')
            ->join('catalog.categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('catalog.brands as b', 'b.id', '=', 'p.brand_id')
            ->whereIn('p.id', $ids)->where('p.status', 'active')->whereNull('p.deleted_at')
            ->get(['p.id', 'p.name', 'b.name as brand', 'c.name as category']);

        [$rows, $words] = [[], []];
        foreach ($products as $product) {
            [$name, $brand, $category] = array_map(SearchText::plain(...), [$product->name, $product->brand ?? '', $product->category]);
            $rows[] = ['product_id' => $product->id, 'name' => $name, 'brand' => $brand, 'category' => $category];
            foreach (array_unique(explode(' ', trim("{$name} {$brand} {$category}"))) as $word) {
                $words[] = ['product_id' => $product->id, 'word' => $word];
            }
        }

        DB::table('catalog.product_search')->whereIn('product_id', $ids)->delete();
        DB::table('catalog.search_words')->whereIn('product_id', $ids)->delete();
        if ($rows === []) {
            return;
        }

        DB::insert(<<<'SQL'
            INSERT INTO catalog.product_search (product_id, name, brand, name_stems, document)
            SELECT product_id, name, nullif(brand, ''), coalesce(catalog.search_stems(name), ''),
                   setweight(to_tsvector('simple', concat_ws(' ', name, catalog.search_stems(name))), 'A')
                || setweight(to_tsvector('simple', concat_ws(' ', brand, catalog.search_stems(brand))), 'B')
                || setweight(to_tsvector('simple', concat_ws(' ', category, catalog.search_stems(category))), 'C')
            FROM jsonb_to_recordset(?::jsonb) AS r(product_id text, name text, brand text, category text)
            SQL, [json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
        DB::insert('INSERT INTO catalog.search_words (product_id, word) SELECT product_id, word FROM jsonb_to_recordset(?::jsonb) AS r(product_id text, word text)',
            [json_encode($words, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    }
}
