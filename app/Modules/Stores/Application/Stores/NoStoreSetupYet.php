<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

/** Default until service areas and timings exist (KAN-261): no store has them, so none can open. */
final class NoStoreSetupYet implements FindsStoreSetup
{
    public function forStores(array $storeIds): array
    {
        return [];
    }
}
