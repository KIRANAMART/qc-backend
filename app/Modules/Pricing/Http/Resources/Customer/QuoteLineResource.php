<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Contracts\Quotes\LineStatus;
use App\Modules\Pricing\Contracts\Quotes\QuoteLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One item of the bill.
 *
 * @property QuoteLine $resource
 */
final class QuoteLineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $line = $this->resource;

        return [
            'pack_size_id' => $line->packSizeId,
            /** @var string|null Null = our own store sells it. */
            'listing_id' => $line->listingId,
            /** @var string|null Null = our own store sells it. */
            'vendor_id' => $line->vendorId,
            'quantity' => $line->quantity,
            // sold_out and not_sold_here are not on the bill. The others are, but only ok can be ordered.
            'status' => $line->status,
            /** @var int|null Of one piece. Null when nobody sells it there. */
            'price_paise' => $line->pricePaise,
            /** @var int|null Of one piece. Null for loose items. */
            'mrp_paise' => $line->mrpPaise,
            'total_paise' => $line->totalPaise(),
            /** @var int The same at MRP; loose items at their price. */
            'mrp_total_paise' => $line->mrpTotalPaise(),
            /** @var int|null Only for not_enough_stock: how many are left. */
            'available' => $line->status === LineStatus::NotEnough ? $line->available : null,
        ];
    }
}
