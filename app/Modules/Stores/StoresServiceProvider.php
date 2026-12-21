<?php

declare(strict_types=1);

namespace App\Modules\Stores;

use App\Modules\Stores\Application\Cities\CountDarkStores;
use App\Modules\Stores\Application\Cities\CountsCityStores;
use App\Modules\Stores\Application\Stores\FindsStoreSetup;
use App\Modules\Stores\Application\Stores\NoStoreSetupYet;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class StoresServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CountsCityStores::class, CountDarkStores::class);
        // Service area and timings per store; KAN-261 binds the real one.
        $this->app->bind(FindsStoreSetup::class, NoStoreSetupYet::class);
    }

    public function boot(): void
    {
        parent::boot();

        Route::pattern('city', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('city', City::class);
        Route::pattern('store', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('store', DarkStore::class);
    }

    protected function moduleName(): string
    {
        return 'Stores';
    }
}
