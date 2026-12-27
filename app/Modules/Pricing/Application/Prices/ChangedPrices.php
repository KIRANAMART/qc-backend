<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Pricing\Application\Shared\PricingException;

/** Several prices at once: each one works or fails on its own. */
final class ChangedPrices
{
    /** @var list<array{pack_size_id: string, store_id: string}> */
    public array $done = [];

    /** @var list<array{pack_size_id: string, store_id: string, code: string, message: string}> */
    public array $failed = [];

    public function done(string $packSizeId, string $storeId): void
    {
        $this->done[] = ['pack_size_id' => $packSizeId, 'store_id' => $storeId];
    }

    public function failed(string $packSizeId, string $storeId, PricingException $problem): void
    {
        $this->failed[] = ['pack_size_id' => $packSizeId, 'store_id' => $storeId, 'code' => $problem->problemCode(), 'message' => $problem->getMessage()];
    }
}
