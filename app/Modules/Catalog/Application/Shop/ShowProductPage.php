<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Products\DescribeProducts;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** GET /customer/v1/catalog/products/{product}. Not sold at the place is an answer, hidden is a 404. */
final class ShowProductPage
{
    public function __construct(
        private readonly DescribeProducts $products,
        private readonly DescribeShopProducts $describe,
        private readonly FindSimilarProducts $similar,
    ) {}

    public function __invoke(ShopPlace $place, Product $product): ProductPage
    {
        $view = $this->products->one($product);
        if ($view->hiddenBecause !== null) {
            throw (new ModelNotFoundException)->setModel(Product::class, [$product->id]);
        }
        $shown = $this->describe->many($place->serviceability, [$product])[0];

        return new ProductPage($place, $shown, $view, $view->medicine ? [] : ($this->similar)($place->serviceability, $shown));
    }
}
