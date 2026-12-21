<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Domain\Models\DarkStore;

/** A store with its setup steps, as the list shows it. */
final readonly class StoreView
{
    public function __construct(
        public DarkStore $store,
        public StoreSetup $setup,
    ) {}
}
