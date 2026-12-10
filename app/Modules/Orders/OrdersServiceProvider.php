<?php

declare(strict_types=1);

namespace App\Modules\Orders;

use App\Support\Modules\ModuleServiceProvider;

final class OrdersServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Orders';
    }
}
