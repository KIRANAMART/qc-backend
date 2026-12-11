<?php

declare(strict_types=1);

namespace App\Providers;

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
        foreach (['admin', 'customer', 'vendor'] as $group) {
            Scramble::registerApi("{$group}-v1", ['api_path' => "{$group}/v1"])
                ->expose(ui: "/docs/{$group}-v1", document: "/docs/{$group}-v1.json");
        }
    }
}
