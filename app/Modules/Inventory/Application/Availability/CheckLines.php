<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Availability;

use App\Modules\Inventory\Contracts\Stock\AvailableLine;
use App\Modules\Inventory\Contracts\Stock\CheckAvailability;
use App\Modules\Inventory\Contracts\Stock\StockLine;

final class CheckLines implements CheckAvailability
{
    public function __construct(private readonly FindStockItems $items) {}

    public function of(array $lines): array
    {
        $items = ($this->items)($lines);

        return array_map(function (StockLine $line) use ($items): AvailableLine {
            $available = ($items[$line->key()] ?? null)?->available() ?? 0;

            return new AvailableLine($line, $available, ShowStock::of($available)->most);
        }, $lines);
    }
}
