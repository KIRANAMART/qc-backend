<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Application\Shared\StoresInScope;

/** GET /admin/v1/inventory/counts/size */
final class ShowCountSize
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly PlanCount $plan,
        private readonly OpenCounts $open,
    ) {}

    public function __invoke(CountChoice $choice): CountSize
    {
        $this->stores->one($choice->storeId);
        $plan = ($this->plan)($choice);

        return new CountSize($plan, $this->open->with($choice->storeId, $plan->packSizeIds), $this->open->number($choice->storeId));
    }
}
