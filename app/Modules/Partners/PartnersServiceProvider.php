<?php

declare(strict_types=1);

namespace App\Modules\Partners;

use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class PartnersServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // Admin routes only: a draft belongs to the vendor, staff get a 404 for it.
        Route::pattern('vendor_application', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::bind('vendor_application', fn (string $id): VendorApplication => VendorApplication::query()
            ->visibleToStaff()
            ->findOrFail(strtolower($id)));
        // Looked up inside its {vendor_application} (scopeBindings), so no Route::model here.
        Route::pattern('document', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
    }

    protected function moduleName(): string
    {
        return 'Partners';
    }
}
