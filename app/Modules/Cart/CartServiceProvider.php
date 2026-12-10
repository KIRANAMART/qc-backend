<?php

declare(strict_types=1);

namespace App\Modules\Cart;

use App\Support\Modules\ModuleServiceProvider;

final class CartServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Cart';
    }
}
