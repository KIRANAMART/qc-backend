<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Search\MoreProducts;
use App\Modules\Catalog\Application\Search\SearchMeaning;
use App\Modules\Catalog\Application\Search\SearchPage;
use App\Modules\Catalog\Application\Shop\FilterChoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything around the products of a search.
 *
 * @property SearchPage $resource
 */
final class SearchPageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $page = $this->resource;
        $answer = $page->answer;

        return [
            'place' => new ShopPlaceResource($page->place),
            /** found; corrected: nothing fits the typed words, these are for searched_for; did_you_mean: not sure, see did_you_mean; not_sold_here: we have it, but nobody sells it at this place; nothing. */
            'outcome' => $answer->outcome,
            /** @var string In small letters without signs: "atta 10 kg". */
            'searched_for' => $answer->terms->text(),
            /** @var list<string> Near words with results here, at most 3. */
            'did_you_mean' => $answer->didYouMean,
            /** @var list<array{word: string, means: string}> "Showing products for aloo and potato". */
            'meanings' => array_map(fn (SearchMeaning $meaning): array => ['word' => $meaning->word, 'means' => $meaning->means], $answer->usedMeanings()),
            /** @var array{label: string, found: bool}|null The size in the words. Not found: other sizes are shown. */
            'size' => $answer->sizeFound() === null || $answer->terms->size === null ? null : ['label' => $answer->terms->size->text(), 'found' => $answer->sizeFound()],
            /** @var int Products without filters, sold out ones too. */
            'products' => $page->allProducts,
            'filters' => [
                /** @var list<array{value: string, label: string, count: int}> value: slug. Most products first. Empty with one category. */
                'category' => array_map(fn (FilterChoice $choice): array => ['value' => $choice->value, 'label' => (string) $choice->label, 'count' => $choice->count], $page->categories),
                ...(new FilterMenuResource($page->filters))->toArray($request),
            ],
            /** @var array{reason: 'same_category'|'in_stock'|'similar', category: array{name: string, slug: string}, products: list<ShopProductResource>}|null For a row below the results, 4 to 12 in stock. same_category: fewer than 5 results; in_stock: all results are sold out; similar: not sold here. Only on page 1 without filters. */
            'more' => $page->more === null ? null : $this->more($page->more),
        ];
    }

    /** @return array{reason: 'same_category'|'in_stock'|'similar', category: array{name: string, slug: string}, products: list<ShopProductResource>} */
    private function more(MoreProducts $more): array
    {
        return [
            'reason' => $more->reason->value,
            'category' => ['name' => $more->category->name, 'slug' => $more->category->slug],
            'products' => ShopProductResource::list($more->products),
        ];
    }
}
