<?php

declare(strict_types=1);

namespace App\Modules\Stores;

use App\Modules\Stores\Application\Cities\CountsCityStores;
use App\Modules\Stores\Application\Cities\NoStoresYet;
use App\Modules\Stores\Domain\Models\City;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class StoresServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Store numbers per city; KAN-260 and KAN-261 bind the real ones.
        $this->app->bind(CountsCityStores::class, NoStoresYet::class);
    }

    public function boot(): void
    {
        parent::boot();

        Route::pattern('city', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('city', City::class);
    }

    protected function moduleName(): string
    {
        return 'Stores';
    }
}
