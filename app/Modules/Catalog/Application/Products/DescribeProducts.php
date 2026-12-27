<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Media\SummarizeImages;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

/** Adds what staff need to know next to the saved fields, with one lookup each for the whole page. */
final class DescribeProducts
{
    private const RELATIONS = ['brand', 'taxClass', 'variants', 'answers', 'images.image'];

    public function __construct(
        private readonly LoadProductContext $context,
        private readonly ProductGaps $gaps,
        private readonly SummarizeImages $images,
    ) {}

    public function one(Product $product): ProductView
    {
        $context = ($this->context)();
        $product->load(self::RELATIONS);

        return new ProductView(
            product: $product,
            path: $this->path($product, $context),
            asked: $context->askedIn($product->category_id),
            food: $context->isFood($product->category_id),
            medicine: $context->isMedicine($product->category_id),
            missing: $this->gaps->of($product, $context),
            hiddenBecause: $this->hiddenBecause($product, $context),
            images: $product->images->mapWithKeys(fn (ProductImage $link): array => [$link->image_id => $this->images->one($link->image)])->all(),
        );
    }

    /**
     * @param  list<Product>  $products
     * @return list<ProductListItem>
     */
    public function many(array $products, ProductContext $context, ?ProductVariant $match = null): array
    {
        (new Collection($products))->load(self::RELATIONS);

        return array_map(function (Product $product) use ($context, $match): ProductListItem {
            $main = $product->images->first()?->image;

            return new ProductListItem(
                product: $product,
                path: $this->path($product, $context),
                missing: $product->status === ProductStatus::Draft ? $this->gaps->of($product, $context) : [],
                hiddenBecause: $this->hiddenBecause($product, $context),
                image: $main === null ? null : $this->images->one($main),
                match: $match?->product_id === $product->id ? $match : null,
            );
        }, $products);
    }

    /** @return list<Category> */
    private function path(Product $product, ProductContext $context): array
    {
        $category = $context->tree->find($product->category_id);

        return $category === null ? [] : $context->tree->path($category);
    }

    /** The first reason that fits. */
    private function hiddenBecause(Product $product, ProductContext $context): ?HiddenReason
    {
        $category = $context->tree->find($product->category_id);

        return match (true) {
            $product->status === ProductStatus::Draft => HiddenReason::Draft,
            $product->status === ProductStatus::Hidden => HiddenReason::Hidden,
            $category === null || ! $context->tree->isVisible($category) => HiddenReason::Category,
            $product->brand?->status === CatalogStatus::Hidden => HiddenReason::Brand,
            default => null,
        };
    }
}
