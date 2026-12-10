<?php

declare(strict_types=1);

namespace App\Modules\Partners;

use App\Support\Modules\ModuleServiceProvider;

final class PartnersServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Partners';
    }
}
