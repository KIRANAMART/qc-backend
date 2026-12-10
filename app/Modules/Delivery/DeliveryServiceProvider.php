<?php

declare(strict_types=1);

namespace App\Modules\Delivery;

use App\Support\Modules\ModuleServiceProvider;

final class DeliveryServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Delivery';
    }
}
