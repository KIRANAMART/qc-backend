<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

/** Lines ready to save, or what is wrong with them. */
final readonly class LinePlan
{
    /**
     * @param  list<array<string, mixed>>  $rows  columns of purchase_order_lines
     * @param  array<string, string>  $problems  "lines.3.price_paise" => what is wrong
     */
    public function __construct(
        public array $rows,
        public array $problems,
    ) {}

    public function goodsPaise(): int
    {
        return (int) array_sum(array_column($this->rows, 'goods_paise'));
    }

    public function gstPaise(): int
    {
        return (int) array_sum(array_column($this->rows, 'gst_paise'));
    }
}
