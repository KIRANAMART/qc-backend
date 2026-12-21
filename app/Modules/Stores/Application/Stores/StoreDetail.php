<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreStatusChange;

/** Everything the store page shows. */
final readonly class StoreDetail
{
    /** @param  list<StoreStatusChange>  $recentChanges newest first */
    public function __construct(
        public DarkStore $store,
        public StoreSetup $setup,
        public array $recentChanges,
        public bool $lastOpenInLiveCity,
        public bool $showContact,
    ) {}
}
