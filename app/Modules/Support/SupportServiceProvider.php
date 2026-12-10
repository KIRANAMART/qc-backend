<?php

declare(strict_types=1);

namespace App\Modules\Support;

use App\Support\Modules\ModuleServiceProvider;

final class SupportServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Support';
    }
}
