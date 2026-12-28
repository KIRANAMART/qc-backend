<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Availability;

use App\Modules\Inventory\Domain\ShownStock;

/** ShownStock with the two numbers from config/inventory.php. The only place that reads them. */
final class ShowStock
{
    public static function of(int $pieces): ShownStock
    {
        return ShownStock::of($pieces, (int) config('inventory.shop.few_from'), (int) config('inventory.shop.max_per_order'));
    }
}
