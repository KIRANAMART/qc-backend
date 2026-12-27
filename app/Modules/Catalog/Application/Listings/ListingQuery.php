<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Domain\Enums\ListingStatus;
use App\Modules\Catalog\Domain\Enums\ListingStop;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Listings with their status, the only place where it is worked out. Columns: id, vendor_id, location_id, variant_id,
 * product_id, category_id, barcode, words (what the search looks at), sort_name, position, stopped_because, status.
 */
final class ListingQuery
{
    /**
     * What this vendor sells the way it delivers now. When our staff change that, the listings of the other way stay in
     * the table, out of sight, and are back when it is changed back.
     */
    public function ofShop(VendorShop $shop, CategoryTree $tree): Builder
    {
        $sellable = ShopCategories::ids(ShopCategories::sellable($tree, $shop));
        $registered = [];
        foreach ($tree->inOrder() as $category) {
            if ($shop->maySell($tree->groupOf($category))) {
                $registered[] = $category->id;
            }
        }

        return $this->withStatus($tree, $registered, $sellable)
            ->where('vendor_id', $shop->id)
            ->whereNull('location_id', not: $shop->usesOwnLocations);
    }

    /** Of all vendors. Whether a vendor may sell a product group is not in the status, so check VendorShop::maySellNow(). */
    public function ofAll(CategoryTree $tree): Builder
    {
        return $this->withStatus($tree, null, null);
    }

    /**
     * @param  list<string>|null  $registered  categories of the product groups of the vendor
     * @param  list<string>|null  $sellable  the visible ones it may sell from now
     */
    private function withStatus(CategoryTree $tree, ?array $registered, ?array $sellable): Builder
    {
        $visible = array_map(fn ($category): string => $category->id, array_filter($tree->inOrder(), $tree->isVisible(...)));
        $in = fn (?array $ids): string => $ids === null ? 'true' : 'p.category_id::text = any(?::text[])';
        $array = fn (?array $ids): array => $ids === null ? [] : ['{'.implode(',', $ids).'}'];

        $listings = DB::table('catalog.vendor_listings as l')
            ->join('catalog.product_variants as v', 'v.id', '=', 'l.variant_id')
            ->join('catalog.products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('catalog.brands as b', 'b.id', '=', 'p.brand_id')
            ->select(['l.id', 'l.vendor_id', 'l.location_id', 'l.variant_id', 'l.price_set_at', 'l.stock_set_at', 'l.paused_at',
                'v.product_id', 'v.position', 'v.barcode', 'p.category_id'])
            ->selectRaw('lower(p.name) as sort_name')
            // "amul toned milk 500 ml 500ml"
            ->selectRaw("lower(concat_ws(' ', b.name, p.name, trim_scale(v.size), v.unit, trim_scale(v.size) || v.unit)) as words")
            ->selectRaw("case when p.status <> 'active' then '".ListingStop::Product->value."'
                    when v.status <> 'active' then '".ListingStop::PackSize->value."'
                    when b.status = 'hidden' then '".ListingStop::Brand->value."'
                    when not ({$in($visible)}) then '".ListingStop::Category->value."'
                    when not ({$in($registered)}) then '".ListingStop::ProductGroup->value."'
                    when not ({$in($sellable)}) then '".ListingStop::DrugLicence->value."'
                end as stopped_because", [...$array($visible), ...$array($registered), ...$array($sellable)]);

        $status = DB::query()->fromSub($listings, 'listings')->select('*')
            ->selectRaw("case when stopped_because is not null then '".ListingStatus::Stopped->value."'
                when price_set_at is null or stock_set_at is null then '".ListingStatus::ToFinish->value."'
                when paused_at is not null then '".ListingStatus::Paused->value."'
                else '".ListingStatus::Live->value."' end as status");

        return DB::query()->fromSub($status, 'listings');
    }
}
