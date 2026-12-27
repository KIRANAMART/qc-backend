<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Cod;

use App\Modules\Pricing\Application\Settings\SettingsCache;
use App\Modules\Pricing\Contracts\Cod\CashOnDelivery;
use App\Modules\Pricing\Contracts\Cod\FindsCashOnDelivery;
use LogicException;

final class FindCashOnDelivery implements FindsCashOnDelivery
{
    public function __construct(private readonly SettingsCache $settings) {}

    public function inCity(string $cityId): CashOnDelivery
    {
        $all = $this->settings->cod();
        $setting = $all->firstWhere('city_id', $cityId) ?? $all->firstWhere('city_id', null) ?? throw new LogicException('The default for cash on delivery is missing. The migration of KAN-442 adds it.');

        return new CashOnDelivery($setting->enabled, $setting->max_order_paise);
    }
}
