<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Application\Categories\CustomerCategoryCache;
use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Products\NoProductsYet;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // KAN-369 binds the real counts.
        $this->app->bind(CountsProducts::class, NoProductsYet::class);
        $this->app->when(CustomerCategoryCache::class)->needs('$seconds')->giveConfig('catalog.category_cache_seconds');
    }

    public function boot(): void
    {
        parent::boot();

        $models = ['category' => Category::class, 'brand' => Brand::class, 'attribute' => Attribute::class, 'tax_class' => TaxClass::class];
        foreach ($models as $parameter => $model) {
            Route::pattern($parameter, '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
            Route::model($parameter, $model);
        }
    }

    protected function moduleName(): string
    {
        return 'Catalog';
    }
}
