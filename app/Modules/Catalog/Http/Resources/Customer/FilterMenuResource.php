<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\FilterChoice;
use App\Modules\Catalog\Application\Shop\FilterMenu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Filters for this list. Each count is the number of products when the choice is picked next to the choices in the other
 * filters. An empty filter is not shown.
 *
 * @property FilterMenu $resource
 */
final class FilterMenuResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $menu = $this->resource;

        return [
            /** @var int|null Products with 5% off or more. Null = no such filter here. */
            'offer' => $menu->offer,
            /** @var int|null Products delivered from our store. Null when all or none are. */
            'our_store' => $menu->ourStore,
            /** @var list<array{value: string, label: string, count: int}> */
            'food_type' => array_map($this->choice(...), $menu->foodTypes),
            /** @var list<array{value: string, label: string, count: int}> value: brand id. Most products first. */
            'brand' => array_map($this->choice(...), $menu->brands),
            /** @var list<array{value: string, count: int}> value: from-to in paise, both included: "0-4999", "10000-". */
            'price' => array_map(fn (FilterChoice $choice): array => ['value' => $choice->value, 'count' => $choice->count], $menu->prices),
            /** @var list<array{value: string, label: string, count: int}> India first, then A to Z. Also with one country. */
            'country' => array_map($this->choice(...), $menu->countries),
        ];
    }

    /** @return array{value: string, label: string, count: int} */
    private function choice(FilterChoice $choice): array
    {
        return ['value' => $choice->value, 'label' => (string) $choice->label, 'count' => $choice->count];
    }
}
