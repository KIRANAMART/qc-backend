<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    abstract protected function moduleName(): string;

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/'.$this->moduleName().'/Database/Migrations'));
    }
}
