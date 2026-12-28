<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

final class StockFileColumns
{
    public const REQUIRED = ['sku', 'stock'];

    /** What an upload reads. Other columns, like the names in our download, are only there for people. */
    public const READ = [...self::REQUIRED, 'stock_now', 'sold_out', 'low_at', 'location'];

    /** Our download. */
    public const DOWNLOAD = ['sku', 'stock', 'stock_now', 'sold_out', 'low_at', 'location', 'product', 'size'];

    /** In front of the error file. */
    public const REPORT = ['line', 'problem'];

    /** Instead of a level: no warning any more. */
    public const NO_LEVEL = '[none]';
}
