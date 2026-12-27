<?php

declare(strict_types=1);

namespace App\Modules\Payments;

use App\Modules\Payments\Application\NoOnlinePaymentsYet;
use App\Modules\Payments\Contracts\ChecksOnlinePayments;
use App\Support\Modules\ModuleServiceProvider;

final class PaymentsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ChecksOnlinePayments::class, NoOnlinePaymentsYet::class);
    }

    protected function moduleName(): string
    {
        return 'Payments';
    }
}
