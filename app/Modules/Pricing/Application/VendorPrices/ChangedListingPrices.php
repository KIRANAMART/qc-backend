<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Pricing\Application\Shared\PricingException;

/** Several prices of a vendor at once: each one works or fails on its own. */
final class ChangedListingPrices
{
    /** @var list<string> listing ids */
    public array $done = [];

    /** @var list<array{listing_id: string, code: string, message: string}> */
    public array $failed = [];

    public function failed(string $listingId, PricingException $problem): void
    {
        $this->failed[] = ['listing_id' => $listingId, 'code' => $problem->problemCode(), 'message' => $problem->getMessage()];
    }
}
