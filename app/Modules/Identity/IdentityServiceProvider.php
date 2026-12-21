<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Application\Access\NoRolesYetAccessResolver;
use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Middleware\RequireStaffPermission;
use App\Modules\Identity\Infrastructure\Auth\StaffTokenGuard;
use App\Modules\Identity\Infrastructure\Console\CreateStaffUserCommand;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ResolvesStaffAccess::class, NoRolesYetAccessResolver::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Guard "staff" (config/auth.php): bearer access tokens of the admin web.
        Auth::viaRequest('staff-token', new StaffTokenGuard);

        // Route middleware "staff.permission:<code>" and {staff_user} binding (ULID only, else 404).
        $this->app->make(Router::class)->aliasMiddleware(RequireStaffPermission::ALIAS, RequireStaffPermission::class);
        Route::pattern('staff_user', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('staff_user', StaffUser::class);

        if ($this->app->runningInConsole()) {
            $this->commands([CreateStaffUserCommand::class]);
        }
    }

    protected function moduleName(): string
    {
        return 'Identity';
    }
}
