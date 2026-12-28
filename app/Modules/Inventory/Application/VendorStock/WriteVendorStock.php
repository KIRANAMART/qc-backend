<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\Stock\StockChange;

/** The only place that saves what a vendor says about its stock, typed or from a file. Call it with the items locked by LockVendorListings. */
final class WriteVendorStock
{
    public function __construct(
        private readonly SwitchSoldOut $switch,
        private readonly ChangeStock $change,
        private readonly CountNothing $countNothing,
    ) {}

    /**
     * @param  list<VendorStockWrite>  $writes
     * @param  MovementSource|null  $source  needed when a number changes
     */
    public function __invoke(array $writes, VendorActor $by, ?MovementSource $source = null): void
    {
        $changes = $nothing = [];
        foreach ($writes as $write) {
            if ($write->soldOut !== null) {
                ($this->switch)($write->item, $write->soldOut, $by);
            }
            $pieces = $write->onHand === null ? 0 : $write->onHand - $write->item->on_hand;
            if ($pieces !== 0 && $source !== null) {
                $changes[] = StockChange::move($write->item, $pieces, $source);
            } elseif ($write->onHand === 0) {
                $nothing[] = $write->item;
            }
        }
        ($this->change)($changes);
        ($this->countNothing)($nothing);
    }
}
