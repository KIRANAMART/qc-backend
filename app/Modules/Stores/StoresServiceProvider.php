<?php

declare(strict_types=1);

namespace App\Modules\Stores;

use App\Support\Modules\ModuleServiceProvider;

final class StoresServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Stores';
    }
}
