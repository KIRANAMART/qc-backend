<?php

declare(strict_types=1);

namespace App\Modules\Pricing;

use App\Support\Modules\ModuleServiceProvider;

final class PricingServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Pricing';
    }
}
