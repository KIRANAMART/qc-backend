<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

/** Several products of a vendor at once: each one works or fails on its own. */
final class ChangedVendorStock
{
    /** @var list<string> listing ids */
    public array $done = [];

    /** @var list<array{listing_id: string, code: string, message: string, on_hand: int|null, reserved: int|null}> */
    public array $failed = [];

    public function failed(string $listingId, VendorStockException $problem): void
    {
        $numbers = $problem->extensions();
        $this->failed[] = ['listing_id' => $listingId, 'code' => $problem->problemCode(), 'message' => $problem->getMessage(), 'on_hand' => $numbers['on_hand'] ?? null, 'reserved' => $numbers['reserved'] ?? null];
    }
}
