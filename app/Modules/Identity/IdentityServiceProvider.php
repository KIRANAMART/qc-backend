<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Application\Access\NoRolesYetAccessResolver;
use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Infrastructure\Auth\StaffTokenGuard;
use App\Modules\Identity\Infrastructure\Console\CreateStaffUserCommand;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Auth;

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

        if ($this->app->runningInConsole()) {
            $this->commands([CreateStaffUserCommand::class]);
        }
    }

    protected function moduleName(): string
    {
        return 'Identity';
    }
}
