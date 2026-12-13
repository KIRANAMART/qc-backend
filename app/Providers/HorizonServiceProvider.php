<?php

namespace App\Providers;

use App\Http\Middleware\HorizonBasicAuth;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Horizon::routeSmsNotificationsTo('15556667777');
        // Horizon::routeMailNotificationsTo('example@example.com');
        // Horizon::routeSlackNotificationsTo('slack-webhook-url', '#channel');
    }

    /**
     * Who may open Horizon outside "local". HorizonBasicAuth (config horizon.middleware) asks the
     * browser for the admin login; this gate checks it again so the dashboard never opens without it.
     * Replace with an admin role check once backend admin auth exists (Identity module).
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', fn ($user = null): bool => HorizonBasicAuth::allows(request()));
    }
}
