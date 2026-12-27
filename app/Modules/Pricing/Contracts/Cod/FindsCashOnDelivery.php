<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Cod;

/** May this order be paid in cash (KAN-442)? Ask on the payment step and again when the order is placed. */
interface FindsCashOnDelivery
{
    public function inCity(string $cityId): CashOnDelivery;
}
