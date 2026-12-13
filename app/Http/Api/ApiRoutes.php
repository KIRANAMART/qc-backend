<?php

declare(strict_types=1);

namespace App\Http\Api;

use Illuminate\Support\Facades\Route;

/**
 * Registers every API group: /{app}/v1 with its own middleware group and route names.
 *
 * Inside a group the routes come from:
 *   1. routes/api/{app}_v1.php                        shared routes (health)
 *   2. app/Modules/<Module>/Http/routes/{app}_v1.php  routes owned by each module
 *
 * A module file starts with its own prefix, e.g.
 *   Route::prefix('orders')->name('orders.')->group(function () { ... });
 * Allowed prefixes per module are in config/api.php ("modules"); RouteConventionTest checks them.
 */
final class ApiRoutes
{
    public static function register(): void
    {
        foreach (ApiGroup::cases() as $group) {
            Route::middleware($group->key())
                ->prefix($group->prefix())
                ->name($group->routeName())
                ->group(function () use ($group): void {
                    Route::group([], base_path($group->sharedRouteFile()));

                    foreach (self::moduleRouteFiles($group, app_path('Modules')) as $file) {
                        Route::group([], $file);
                    }
                });
        }
    }

    /**
     * Module route files for one group, sorted by module name so route order is stable.
     *
     * @return list<string>
     */
    public static function moduleRouteFiles(ApiGroup $group, string $modulesPath): array
    {
        $files = glob(rtrim($modulesPath, '/').'/*/Http/routes/'.$group->moduleRouteFileName()) ?: [];
        sort($files);

        return $files;
    }
}
