<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

use App\Http\Api\ProblemException;

/** The order was cancelled, so it gets no pieces any more. Place a new one. */
final class StockReservationEnded extends ProblemException
{
    public function __construct()
    {
        parent::__construct(409, 'STOCK_RESERVATION_ENDED', 'This order was cancelled. Its items are not kept any more.');
    }
}
