<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\PackSizes;

use App\Modules\Catalog\Contracts\PackSizes\FollowsPackSizes;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Closure;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Database\Eloquent\Builder;

/** Tells the modules that keep something about pack sizes, inside the transaction of the change. */
final class TellPackSizeFollowers
{
    /** @param  iterable<FollowsPackSizes>  $followers */
    public function __construct(#[Tag(FollowsPackSizes::class)] private readonly iterable $followers) {}

    /** @param  list<string>  $packSizeIds */
    public function changed(array $packSizeIds): void
    {
        if ($packSizeIds === []) {
            return;
        }
        foreach ($this->followers as $follower) {
            $follower->packSizesChanged($packSizeIds);
        }
    }

    public function changedBrand(string $brandId): void
    {
        $this->changed($this->ids(fn (Builder $product) => $product->where('brand_id', $brandId)));
    }

    /** @param  list<string>  $categoryIds */
    public function changedCategories(array $categoryIds): void
    {
        $this->changed($this->ids(fn (Builder $product) => $product->whereIn('category_id', $categoryIds)));
    }

    /**
     * @param  Closure(Builder<Product>): mixed  $filter
     * @return list<string>
     */
    private function ids(Closure $filter): array
    {
        $products = Product::query()->select('id');
        $filter($products);

        return array_values(ProductVariant::query()->whereIn('product_id', $products)->orderBy('id')->pluck('id')->all());
    }
}
