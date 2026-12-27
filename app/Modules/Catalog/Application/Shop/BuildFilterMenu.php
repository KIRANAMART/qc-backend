<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Domain\Models\AttributeValue;
use App\Modules\Catalog\Domain\Models\Brand;

/**
 * Which filters make sense for a list, and how many products each choice gives. A filter with only one choice is left
 * out, except the country: customers must always be able to pick it (E-commerce rules).
 */
final class BuildFilterMenu
{
    /** @param  list<RangeItem>  $items  the whole list, before any filter */
    public function __invoke(array $items, ShopFilters $picked): FilterMenu
    {
        $labels = $this->labels();

        $foodTypes = $this->choices($items, $picked, ShopFilter::FoodType, fn (RangeItem $item): ?string => $item->foodType, $picked->foodTypes, $labels['food_type'] ?? []);
        $brands = $this->choices($items, $picked, ShopFilter::Brand, fn (RangeItem $item): ?string => $item->brandId, $picked->brandIds, $this->brandNames($items));
        usort($brands, fn (FilterChoice $a, FilterChoice $b): int => [$b->count, mb_strtolower((string) $a->label)] <=> [$a->count, mb_strtolower((string) $b->label)]);
        $countries = $this->choices($items, $picked, ShopFilter::Country, fn (RangeItem $item): ?string => $item->country, $picked->countries, $labels['country_of_origin'] ?? [], keepSingle: true);
        usort($countries, fn (FilterChoice $a, FilterChoice $b): int => [$a->value !== 'in', $a->label] <=> [$b->value !== 'in', $b->label]);

        $offer = new ShopFilters(offer: true);
        $ourStore = new ShopFilters(ourStore: true);
        $fromOurStore = count($ourStore->apply($items));

        return new FilterMenu(
            offer: $offer->apply($items) === [] ? null : count($offer->apply($picked->apply($items, ShopFilter::Offer))),
            ourStore: $fromOurStore === 0 || $fromOurStore === count($items) ? null : count($ourStore->apply($picked->apply($items, ShopFilter::OurStore))),
            foodTypes: $foodTypes,
            brands: $brands,
            prices: $this->prices($items, $picked),
            countries: $countries,
        );
    }

    /**
     * The categories the products are in, lowest level, most products first. For search results.
     *
     * @param  list<RangeItem>  $items  the whole list, before any filter
     * @return list<FilterChoice> value: slug
     */
    public function categories(array $items, ShopFilters $picked, CategoryTree $tree): array
    {
        $names = [];
        foreach ($items as $item) {
            $names[$item->categoryId] ??= (string) $tree->find($item->categoryId)?->name;
        }
        $choices = $this->choices($items, $picked, ShopFilter::Category, fn (RangeItem $item): string => $item->categoryId, $picked->categoryIds ?? [], $names);
        usort($choices, fn (FilterChoice $a, FilterChoice $b): int => [$b->count, mb_strtolower((string) $a->label)] <=> [$a->count, mb_strtolower((string) $b->label)]);

        return array_map(fn (FilterChoice $choice): FilterChoice => new FilterChoice((string) $tree->find($choice->value)?->slug, $choice->label, $choice->count), $choices);
    }

    /**
     * @param  list<RangeItem>  $items
     * @param  callable(RangeItem): (string|null)  $valueOf
     * @param  list<string>  $pickedValues  stay in the list with 0 products, so they can be taken off
     * @param  array<string, string>  $labels  value => label
     * @return list<FilterChoice>
     */
    private function choices(array $items, ShopFilters $picked, ShopFilter $filter, callable $valueOf, array $pickedValues, array $labels, bool $keepSingle = false): array
    {
        $all = array_unique(array_filter(array_map($valueOf, $items), is_string(...)));
        if ($all === [] || (count($all) === 1 && ! $keepSingle)) {
            return [];
        }

        $counts = array_count_values(array_filter(array_map($valueOf, $picked->apply($items, $filter)), is_string(...)));
        $choices = [];
        foreach ($all as $value) {
            $count = $counts[$value] ?? 0;
            if (isset($labels[$value]) && ($count > 0 || in_array($value, $pickedValues, true))) {
                $choices[] = new FilterChoice($value, $labels[$value], $count);
            }
        }

        return $choices;
    }

    /**
     * @param  list<RangeItem>  $items
     * @return list<FilterChoice>
     */
    private function prices(array $items, ShopFilters $picked): array
    {
        $steps = PriceStep::for(array_map(fn (RangeItem $item): int => $item->pricePaise, $items));
        $others = $picked->apply($items, ShopFilter::Price);
        $texts = array_map(fn (PriceStep $step): string => $step->text(), $picked->prices);

        $choices = [];
        foreach (count($steps) < 2 ? [] : $steps as $step) {
            $count = count(array_filter($others, fn (RangeItem $item): bool => $step->has($item->pricePaise)));
            if ($count > 0 || in_array($step->text(), $texts, true)) {
                $choices[] = new FilterChoice($step->text(), null, $count);
            }
        }

        return $choices;
    }

    /** @return array<string, array<string, string>> attribute code => value code => label */
    private function labels(): array
    {
        $labels = [];
        foreach (AttributeValue::query()->toBase()
            ->join('catalog.attributes as a', 'a.id', '=', 'attribute_id')
            ->whereIn('a.code', ['food_type', 'country_of_origin'])
            ->whereNotNull('catalog.attribute_values.code')
            ->get(['a.code as attribute', 'catalog.attribute_values.code', 'label']) as $value) {
            $labels[$value->attribute][$value->code] = $value->label;
        }

        return $labels;
    }

    /**
     * @param  list<RangeItem>  $items
     * @return array<string, string>
     */
    private function brandNames(array $items): array
    {
        $ids = array_values(array_unique(array_filter(array_map(fn (RangeItem $item): ?string => $item->brandId, $items))));

        return Brand::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
