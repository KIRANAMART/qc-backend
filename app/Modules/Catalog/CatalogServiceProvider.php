<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Application\Categories\CustomerCategoryCache;
use App\Modules\Catalog\Application\Imports\ReadsProductForm;
use App\Modules\Catalog\Application\Listings\FindListings;
use App\Modules\Catalog\Application\Listings\FindOffers;
use App\Modules\Catalog\Application\Listings\MarkListingsReady;
use App\Modules\Catalog\Application\Listings\NoListingOrdersYet;
use App\Modules\Catalog\Application\Listings\NoListingPricesYet;
use App\Modules\Catalog\Application\Listings\NoListingStockYet;
use App\Modules\Catalog\Application\Listings\RemoveListingsOfLocation;
use App\Modules\Catalog\Application\Media\EditsPictures;
use App\Modules\Catalog\Application\PackSizes\ChangeMrp;
use App\Modules\Catalog\Application\PackSizes\FindPackSizes;
use App\Modules\Catalog\Application\PackSizes\FindSupplyFacts;
use App\Modules\Catalog\Application\Products\CountProducts;
use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Search\BlockedWords;
use App\Modules\Catalog\Application\Search\CountSearch;
use App\Modules\Catalog\Application\Search\ListPopularWords;
use App\Modules\Catalog\Application\Search\LoadSynonyms;
use App\Modules\Catalog\Application\Shared\NameCatalogMasters;
use App\Modules\Catalog\Application\Shop\LoadRange;
use App\Modules\Catalog\Application\Shop\ShopListRounds;
use App\Modules\Catalog\Application\StoreGoods\NoStorePricesYet;
use App\Modules\Catalog\Application\StoreGoods\NoStoreStockYet;
use App\Modules\Catalog\Application\VendorRequests\KeepPackPhotos;
use App\Modules\Catalog\Contracts\Listings\CountsOpenListingOrders;
use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\FindsListingStock;
use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Catalog\Contracts\Listings\MarksListingsReady;
use App\Modules\Catalog\Contracts\Masters\NamesCatalogMasters;
use App\Modules\Catalog\Contracts\PackSizes\ChangesMrp;
use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Catalog\Contracts\Photos\KeepsPackPhotos;
use App\Modules\Catalog\Contracts\StoreGoods\ClearsShopLists;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStorePrices;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Infrastructure\Console\CleanUpFilesCommand;
use App\Modules\Catalog\Infrastructure\Console\CleanUpMediaCommand;
use App\Modules\Catalog\Infrastructure\Console\RefreshSearchCommand;
use App\Modules\Catalog\Infrastructure\Console\SeedCategoriesCommand;
use App\Modules\Catalog\Infrastructure\Imports\ProductFormReader;
use App\Modules\Catalog\Infrastructure\Media\GdPictures;
use App\Modules\Partners\Contracts\CleansUpRemovedLocation;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CountsProducts::class, CountProducts::class);
        $this->app->bind(EditsPictures::class, GdPictures::class);
        $this->app->bind(ReadsProductForm::class, ProductFormReader::class);
        // Pack sizes for Pricing and Inventory (KAN-441).
        $this->app->bind(FindsPackSizes::class, FindPackSizes::class);
        $this->app->bind(FindsSupplyFacts::class, FindSupplyFacts::class);
        $this->app->bind(ChangesMrp::class, ChangeMrp::class);
        $this->app->bind(NamesCatalogMasters::class, NameCatalogMasters::class);
        $this->app->bind(KeepsPackPhotos::class, KeepPackPhotos::class);
        // Vendor listings for the other modules (KAN-371). Pricing, Inventory and Orders bind the real three below.
        $this->app->bind(FindsListings::class, FindListings::class);
        $this->app->bind(FindsOffers::class, FindOffers::class);
        $this->app->bind(MarksListingsReady::class, MarkListingsReady::class);
        $this->app->bindIf(FindsListingPrices::class, NoListingPricesYet::class);
        $this->app->bindIf(FindsListingStock::class, NoListingStockYet::class);
        $this->app->bindIf(CountsOpenListingOrders::class, NoListingOrdersYet::class);
        // What we sell ourselves (KAN-372). Inventory and Pricing bind the real two.
        $this->app->bindIf(FindsStoreStock::class, NoStoreStockYet::class);
        $this->app->bindIf(FindsStorePrices::class, NoStorePricesYet::class);
        // Prices changed: customers see them at once (KAN-449).
        $this->app->bind(ClearsShopLists::class, ShopListRounds::class);
        $this->app->tag([RemoveListingsOfLocation::class], CleansUpRemovedLocation::class);
        $this->app->when(CustomerCategoryCache::class)->needs('$seconds')->giveConfig('catalog.category_cache_seconds');
        $this->app->when(LoadRange::class)->needs('$seconds')->giveConfig('catalog.shop.range_seconds');
        // Word lists of the search (KAN-373).
        $this->app->when(LoadSynonyms::class)->needs('$list')->giveConfig('catalog-search.synonyms');
        $this->app->when(BlockedWords::class)->needs('$words')->giveConfig('catalog-search.blocked_words');
        $this->app->when(ListPopularWords::class)->needs('$starterWords')->giveConfig('catalog-search.starter_words');
        $this->app->when(CountSearch::class)->needs('$secret')->giveConfig('app.key');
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

        // Customer pages: /category/toned-milk.
        Route::pattern('category_slug', '[a-z0-9-]{1,80}');

        // Vendor routes: vendor.permission answers 404 for a listing or request of another vendor (BelongsToVendor).
        Route::pattern('vendor_listing', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::bind('vendor_listing', fn (string $id): VendorListing => VendorListing::query()->findOrFail(strtolower($id)));

        // By id or by the number staff see: IM-000031, EX-000032.
        foreach (FileJobKind::cases() as $kind) {
            Route::pattern($kind->value, "[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}|(?i:{$kind->prefix()})-[0-9]{1,9}");
            Route::bind($kind->value, fn (string $value): FileJob => FileJob::byKey($kind, $value));
        }

        $this->commands([CleanUpMediaCommand::class, CleanUpFilesCommand::class, RefreshSearchCommand::class, SeedCategoriesCommand::class]);
    }

    protected function moduleName(): string
    {
        return 'Catalog';
    }
}
