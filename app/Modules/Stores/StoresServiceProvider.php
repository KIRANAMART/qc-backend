<?php

declare(strict_types=1);

namespace App\Modules\Stores;

use App\Modules\Stores\Application\Cities\CityDirectory;
use App\Modules\Stores\Application\Cities\CountDarkStores;
use App\Modules\Stores\Application\Cities\CountsCityStores;
use App\Modules\Stores\Application\Serviceability\CheckServiceability;
use App\Modules\Stores\Application\Serviceability\FindShopPlace;
use App\Modules\Stores\Application\Stores\FindDarkStores;
use App\Modules\Stores\Application\Stores\FindSavedStoreSetup;
use App\Modules\Stores\Application\Stores\FindsStoreSetup;
use App\Modules\Stores\Application\Stores\FindStoreAddress;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use App\Modules\Stores\Contracts\Stores\FindsStoreAddress;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class StoresServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CountsCityStores::class, CountDarkStores::class);
        $this->app->bind(FindsStoreSetup::class, FindSavedStoreSetup::class);
        $this->app->bind(FindsCities::class, CityDirectory::class);
        $this->app->bind(FindsDarkStores::class, FindDarkStores::class);
        $this->app->bind(FindsStoreAddress::class, FindStoreAddress::class);
        $this->app->bind(ChecksServiceability::class, CheckServiceability::class);
        $this->app->when(CheckServiceability::class)->needs('$etaMinutes')->giveConfig('stores.delivery_minutes');
        // Whose products a visitor without a served place sees (KAN-372).
        $this->app->bind(FindsShopPlace::class, FindShopPlace::class);
        $this->app->when(FindShopPlace::class)->needs('$mainStoreCode')->giveConfig('stores.main_store');
    }

    public function boot(): void
    {
        parent::boot();

        Route::pattern('city', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('city', City::class);
        Route::pattern('store', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('store', DarkStore::class);
        // Looked up inside its {store} (scopeBindings), so no Route::model here.
        Route::pattern('closure', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
    }

    protected function moduleName(): string
    {
        return 'Stores';
    }
}
