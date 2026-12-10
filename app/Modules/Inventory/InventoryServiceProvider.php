<?php

declare(strict_types=1);

namespace App\Modules\Inventory;

use App\Support\Modules\ModuleServiceProvider;

final class InventoryServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Inventory';
    }
}
