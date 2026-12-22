<?php

declare(strict_types=1);

namespace App\Modules\Partners;

use App\Modules\Identity\Contracts\ChecksVendorStatus;
use App\Modules\Partners\Application\Vendors\NoVendorOrdersYet;
use App\Modules\Partners\Application\Vendors\VendorPortalAccess;
use App\Modules\Partners\Contracts\CountsOpenVendorOrders;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Infrastructure\Auth\VendorApplicantTokenGuard;
use App\Modules\Partners\Infrastructure\Console\DeleteOldDraftsCommand;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

final class PartnersServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // A suspended vendor blocks all its logins (KAN-315).
        $this->app->bind(ChecksVendorStatus::class, VendorPortalAccess::class);
        // The Orders module binds the real count.
        $this->app->bindIf(CountsOpenVendorOrders::class, NoVendorOrdersYet::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Guard "vendor-applicant": a business that registers, signed in with an SMS code (KAN-316).
        Auth::viaRequest('vendor-applicant-token', new VendorApplicantTokenGuard);
        if ($this->app->runningInConsole()) {
            $this->commands([DeleteOldDraftsCommand::class]);
        }

        // Admin routes only: a draft belongs to the vendor, staff get a 404 for it.
        Route::pattern('vendor_application', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::bind('vendor_application', fn (string $id): VendorApplication => VendorApplication::query()
            ->visibleToStaff()
            ->findOrFail(strtolower($id)));
        Route::pattern('vendor', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('vendor', Vendor::class);
        Route::pattern('upload', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        // Looked up inside its {vendor_application} (scopeBindings), so no Route::model here.
        Route::pattern('document', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
    }

    protected function moduleName(): string
    {
        return 'Partners';
    }
}
