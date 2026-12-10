<?php

declare(strict_types=1);

namespace App\Modules\Payments;

use App\Support\Modules\ModuleServiceProvider;

final class PaymentsServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Payments';
    }
}
