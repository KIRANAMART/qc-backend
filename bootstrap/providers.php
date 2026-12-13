<?php

use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Providers\ModulesServiceProvider;
use App\Providers\OutboxServiceProvider;
use App\Providers\RateLimitServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    ModulesServiceProvider::class,
    OutboxServiceProvider::class,
    RateLimitServiceProvider::class,
];
