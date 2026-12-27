<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Stores;

/** Our dark stores, for modules that keep something per store (KAN-441). There are few, so it always gives all of them. */
interface FindsDarkStores
{
    /** @return array<string, DarkStoreSummary> store id => store, by code; also stores that are not open yet */
    public function all(): array;
}
