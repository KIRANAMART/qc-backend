<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Inventory\Domain\Models\StockAlert;

final readonly class AlertView
{
    /** @param  array{thumb: string, card: string, full: string}|null  $picture */
    public function __construct(
        public StockAlert $alert,
        public ?PackSize $packSize,
        public ?array $picture,
    ) {}
}
