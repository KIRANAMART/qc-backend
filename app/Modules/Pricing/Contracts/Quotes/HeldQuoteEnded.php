<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

use App\Http\Api\ProblemException;

/** The prices are not kept any more. The app asks for a new bill; when it is higher, the customer decides again. */
final class HeldQuoteEnded extends ProblemException
{
    public function __construct()
    {
        parent::__construct(409, 'PRICE_QUOTE_EXPIRED', 'These prices were kept for a limited time, and it is over. Ask for a new bill.');
    }
}
