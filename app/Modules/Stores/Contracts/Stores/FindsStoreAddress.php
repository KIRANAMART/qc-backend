<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Stores;

interface FindsStoreAddress
{
    public function of(string $storeId): StoreAddress;
}
