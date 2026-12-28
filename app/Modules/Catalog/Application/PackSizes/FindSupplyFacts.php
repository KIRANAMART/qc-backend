<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\PackSizes;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Catalog\Contracts\PackSizes\SupplyFacts;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Partners\Contracts\ProductGroup;
use Illuminate\Support\Facades\DB;

final class FindSupplyFacts implements FindsSupplyFacts
{
    public function __construct(private readonly LoadCategoryTree $tree) {}

    public function of(array $packSizeIds): array
    {
        if ($packSizeIds === []) {
            return [];
        }
        $variants = ProductVariant::query()->with('product.taxClass')->whereKey($packSizeIds)->get();
        $shelfLife = DB::table('catalog.product_answers as a')->join('catalog.attributes as t', 't.id', '=', 'a.attribute_id')
            ->where('t.built_in', true)->where('t.code', 'shelf_life')->whereNull('a.variant_id')->whereIn('a.product_id', $variants->pluck('product_id')->unique()->values())
            ->pluck('a.number', 'a.product_id');
        $tree = ($this->tree)();
        $facts = [];
        foreach ($variants as $variant) {
            $days = $shelfLife[$variant->product_id] ?? null;
            $facts[$variant->id] = new SupplyFacts($variant->product->taxClass?->gst_rate, $variant->product->taxClass?->hsn_code,
                $days === null ? null : (int) $days, $this->group($tree, $variant->product));
        }

        return $facts;
    }

    /** @return 'food'|'medicines'|'other' */
    private function group(CategoryTree $tree, Product $product): string
    {
        $category = $tree->find($product->category_id);

        return match (true) {
            $category === null => 'other',
            $tree->groupOf($category) === ProductGroup::BasicMedicines => 'medicines',
            $tree->isFood($category) => 'food',
            default => 'other',
        };
    }
}
