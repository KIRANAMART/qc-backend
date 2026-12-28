<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use Illuminate\Support\Carbon;

/** Who holds reserved pieces of a stock item. */
final readonly class ReservedPieces
{
    /** @param  'adjustment'|'expired_batch'  $kind  orders and payments come with KAN-503 */
    public function __construct(
        public string $kind,
        public string $refId,
        public string $refNumber,
        public int $pieces,
        public Carbon $since,
    ) {}
}
