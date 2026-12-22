<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Modules\Stores\Application\Stores\FindsStoreSetup;
use App\Modules\Stores\Application\Stores\StoreSetup;

/** Setup steps a test sets by hand, without a real service area and hours. */
final class FakeStoreSetup implements FindsStoreSetup
{
    /** @var array<string, StoreSetup> */
    public array $setups = [];

    public function forStores(array $storeIds): array
    {
        return array_intersect_key($this->setups, array_flip($storeIds));
    }
}
