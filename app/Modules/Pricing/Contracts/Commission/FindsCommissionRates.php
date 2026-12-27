<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Commission;

/**
 * What we keep of the sales of a vendor (KAN-442). Orders copies the rate to the order line when the order is placed; a
 * later change never touches old orders.
 */
interface FindsCommissionRates
{
    /**
     * @param  list<string>  $vendorIds
     * @return array<string, int> vendor id => hundredths of a percent, 1200 = 12%: its own rate, else the default
     */
    public function forVendors(array $vendorIds): array;
}
