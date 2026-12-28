<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

final readonly class ReceiptDetail
{
    /** @param  list<ReceiptLineView>  $lines */
    public function __construct(
        public ReceiptView $view,
        public array $lines,
    ) {}
}
