<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Commission;

use App\Modules\Pricing\Application\Settings\SettingsCache;
use App\Modules\Pricing\Contracts\Commission\FindsCommissionRates;
use LogicException;

final class FindCommissionRates implements FindsCommissionRates
{
    public function __construct(private readonly SettingsCache $settings) {}

    public function forVendors(array $vendorIds): array
    {
        $rates = [];
        foreach ($this->settings->commission() as $rate) {
            $rates[(string) $rate->vendor_id] = $rate->rate_bps;
        }
        $found = [];
        foreach ($vendorIds as $id) {
            $found[$id] = $rates[$id] ?? $rates[''] ?? throw new LogicException('The default commission is missing. The migration of KAN-442 adds it.');
        }

        return $found;
    }
}
