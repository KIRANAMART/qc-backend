<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

final class PriceFileColumns
{
    public const REQUIRED = ['store_code', 'sku', 'selling_price'];

    /** What an upload reads. Other columns, like the names in our download, are only there for people. */
    public const READ = [...self::REQUIRED, 'buying_cost', 'note'];

    /** In front of the error file. */
    public const REPORT = ['line', 'problem'];

    /** Instead of a price: forget the price set by hand. */
    public const TO_RULE = '[rule]';
}
