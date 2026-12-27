<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Search\SuggestedWord;
use App\Modules\Catalog\Application\Search\Suggestions;
use App\Modules\Catalog\Application\Shop\ShopProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The list under the search field.
 *
 * @property Suggestions $resource
 */
final class SuggestionsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $found = $this->resource;

        return [
            'place' => new ShopPlaceResource($found->place),
            /** @var bool Nothing starts with the typed letters; these are for the nearest words. */
            'did_you_mean' => $found->didYouMean,
            /** @var list<array{text: string, meaning_of: string|null}> Search for text. meaning_of: "aloo" for potato, else null. */
            'words' => array_map(fn (SuggestedWord $word): array => ['text' => $word->text, 'meaning_of' => $word->meaningOf], $found->words),
            /** @var array{id: string, name: string, slug: string, parent: string|null}|null parent: name of the category above. */
            'category' => $found->category === null ? null : [
                'id' => $found->category->id, 'name' => $found->category->name, 'slug' => $found->category->slug, 'parent' => $found->parent?->name,
            ],
            /** @var list<SuggestedProductResource> */
            'products' => array_map(fn (ShopProduct $product): SuggestedProductResource => new SuggestedProductResource($product), $found->products),
        ];
    }
}
