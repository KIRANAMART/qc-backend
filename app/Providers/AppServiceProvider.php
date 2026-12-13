<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Api\ApiGroup;
use Dedoc\Scramble\Scramble;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // One OpenAPI document per app group. Docs UI is visible only in the local environment.
        foreach (ApiGroup::cases() as $group) {
            Scramble::registerApi("{$group->value}-v1", ['api_path' => $group->prefix()])
                ->expose(ui: "/docs/{$group->value}-v1", document: "/docs/{$group->value}-v1.json");
        }
    }
}
