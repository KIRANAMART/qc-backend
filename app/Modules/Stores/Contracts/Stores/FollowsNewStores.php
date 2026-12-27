<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Stores;

/** Told in the same transaction when a dark store is made. Tag the class with this interface in the service provider. */
interface FollowsNewStores
{
    public function storeAdded(string $storeId): void;
}
