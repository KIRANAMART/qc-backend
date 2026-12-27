<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Application\Categories\CustomerCategoryCache;
use App\Modules\Catalog\Application\Imports\ReadsProductForm;
use App\Modules\Catalog\Application\Media\EditsPictures;
use App\Modules\Catalog\Application\Products\CountProducts;
use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Infrastructure\Console\CleanUpFilesCommand;
use App\Modules\Catalog\Infrastructure\Console\CleanUpMediaCommand;
use App\Modules\Catalog\Infrastructure\Imports\ProductFormReader;
use App\Modules\Catalog\Infrastructure\Media\GdPictures;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CountsProducts::class, CountProducts::class);
        $this->app->bind(EditsPictures::class, GdPictures::class);
        $this->app->bind(ReadsProductForm::class, ProductFormReader::class);
        $this->app->when(CustomerCategoryCache::class)->needs('$seconds')->giveConfig('catalog.category_cache_seconds');
    }

    public function boot(): void
    {
        parent::boot();

        $models = ['category' => Category::class, 'brand' => Brand::class, 'attribute' => Attribute::class, 'tax_class' => TaxClass::class, 'image' => Image::class];
        foreach ($models as $parameter => $model) {
            Route::pattern($parameter, '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
            Route::model($parameter, $model);
        }

        // By id or by the number staff see: PR-000482.
        Route::pattern('product', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}|[Pp][Rr]-[0-9]{1,9}');
        Route::bind('product', fn (string $value): Product => Product::query()
            ->where(strlen($value) === 26 ? ['id' => strtolower($value)] : ['number' => (int) substr($value, 3)])
            ->firstOrFail());

        // By id or by the number staff see: NP-000214.
        Route::pattern('product_request', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}|[Nn][Pp]-[0-9]{1,9}');
        Route::bind('product_request', fn (string $value): VendorProductRequest => VendorProductRequest::query()
            ->where(strlen($value) === 26 ? ['id' => strtolower($value)] : ['number' => (int) substr($value, 3)])
            ->firstOrFail());

        // By id or by the number staff see: IM-000031, EX-000032.
        foreach (FileJobKind::cases() as $kind) {
            Route::pattern($kind->value, "[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}|(?i:{$kind->prefix()})-[0-9]{1,9}");
            Route::bind($kind->value, fn (string $value): FileJob => FileJob::byKey($kind, $value));
        }

        $this->commands([CleanUpMediaCommand::class, CleanUpFilesCommand::class]);
    }

    protected function moduleName(): string
    {
        return 'Catalog';
    }
}
