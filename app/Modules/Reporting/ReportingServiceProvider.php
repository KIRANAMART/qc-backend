<?php

declare(strict_types=1);

namespace App\Modules\Reporting;

use App\Support\Modules\ModuleServiceProvider;

final class ReportingServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Reporting';
    }
}
