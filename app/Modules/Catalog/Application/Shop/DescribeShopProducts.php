<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Media\SummarizeImages;
use App\Modules\Catalog\Application\Products\DescribePackSizes;
use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use Illuminate\Database\Eloquent\Collection;

/** Reads cards with today's price and stock, with one lookup each for the whole page. */
final class DescribeShopProducts
{
    public function __construct(
        private readonly FindsOffers $offers,
        private readonly DescribePackSizes $packSizes,
        private readonly SummarizeImages $images,
    ) {}

    /**
     * @param  list<string>  $productIds
     * @param  array<string, string>  $wantedSizes  product id => pack size to show on its card
     * @return list<ShopProduct> in the same order; what is not sold any more since the list was made is left out
     */
    public function byIds(Serviceability $place, array $productIds, array $wantedSizes = []): array
    {
        $found = Product::query()->findMany(array_values(array_unique($productIds)))->keyBy('id');
        $products = array_values(array_filter(array_map(fn (string $id): ?Product => $found->get($id), $productIds)));

        return array_values(array_filter($this->many($place, $products, $wantedSizes), fn (ShopProduct $product): bool => $product->sizes !== []));
    }

    /**
     * @param  list<Product>  $products
     * @param  array<string, string>  $wantedSizes  product id => pack size to show on its card
     * @return list<ShopProduct>
     */
    public function many(Serviceability $place, array $products, array $wantedSizes = []): array
    {
        if ($products === []) {
            return [];
        }
        (new Collection($products))->loadMissing(['brand', 'variants', 'images.image']);

        $sizeIds = [];
        foreach ($products as $product) {
            foreach ($product->variants as $packSize) {
                if ($packSize->status === CatalogStatus::Active) {
                    $sizeIds[] = $packSize->id;
                }
            }
        }
        $offers = $this->offers->at($place, $sizeIds);
        $details = $this->packSizes->details(array_keys($offers));
        $foodTypes = $this->foodTypes(array_map(fn (Product $product): string => $product->id, $products));

        return array_map(function (Product $product) use ($offers, $details, $foodTypes, $wantedSizes): ShopProduct {
            $main = $product->images->first()?->image;

            return new ShopProduct(
                product: $product,
                image: $main === null ? null : $this->images->one($main),
                foodType: $foodTypes[$product->id] ?? null,
                sizes: $this->sizes($product, $offers, $details),
                wantedSizeId: $wantedSizes[$product->id] ?? null,
            );
        }, $products);
    }

    /**
     * @param  array<string, non-empty-list<Offer>>  $offers
     * @param  array<string, string>  $details
     * @return list<ShopSize>
     */
    private function sizes(Product $product, array $offers, array $details): array
    {
        return array_values($product->variants
            ->filter(fn (ProductVariant $packSize): bool => isset($offers[$packSize->id]))
            ->sortBy(fn (ProductVariant $packSize): string => SizeOrder::key($packSize->unit, $packSize->size, $packSize->position))
            ->map(fn (ProductVariant $packSize): ShopSize => new ShopSize(
                $packSize, $product->sold_as, $details[$packSize->id] ?? null, self::onePerSeller($offers[$packSize->id])))
            ->all());
    }

    /**
     * A vendor with two shops near the customer is one seller: its best offer counts.
     *
     * @param  non-empty-list<Offer>  $offers  best first
     * @return non-empty-list<Offer>
     */
    private static function onePerSeller(array $offers): array
    {
        $sellers = [];
        foreach ($offers as $offer) {
            $sellers[$offer->vendorId ?? ''] ??= $offer;
        }

        return array_values($sellers);
    }

    /**
     * @param  list<string>  $productIds
     * @return array<string, string> product id => code
     */
    private function foodTypes(array $productIds): array
    {
        return ProductAnswer::query()->toBase()
            ->join('catalog.attributes as a', 'a.id', '=', 'attribute_id')
            ->join('catalog.attribute_values as value', 'value.id', '=', 'value_id')
            ->where('a.code', 'food_type')
            ->whereIn('product_id', $productIds)
            ->pluck('value.code', 'product_id')->all();
    }
}
