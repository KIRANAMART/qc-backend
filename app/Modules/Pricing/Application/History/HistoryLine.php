<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\History;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Partners\Contracts\VendorShop;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

final readonly class HistoryLine
{
    /** The two columns of the sort order: Laravel reads the cursor of the next page from them. */
    public string $id;

    public string $changed_at;

    public function __construct(
        public PriceChange $change,
        public ?PackSize $packSize,
        public ?DarkStoreSummary $store,
        public ?VendorShop $vendor,
    ) {
        $this->id = $change->id;
        $this->changed_at = (string) $change->changed_at;
    }
}
