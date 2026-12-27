<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Contracts\Quotes\QuoteChange;
use App\Modules\Pricing\Contracts\Quotes\QuoteChanges;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What changed since the customer saw the prices last.
 *
 * @property QuoteChanges $resource
 */
final class QuoteChangesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // Don't go on before the customer said yes. Also true when a cheaper item makes the whole bill higher.
            'needs_yes' => $this->resource->needsYes,
            // This cart with the prices and fees the customer saw.
            'to_pay_before_paise' => $this->resource->toPayBeforePaise,
            /** @var list<array{kind: 'item'|'delivery_fee'|'small_cart_fee'|'handling_fee', pack_size_id: string|null, listing_id: string|null, before_paise: int, now_paise: int}> Higher fees, higher prices, then lower ones; the largest difference first. An item: the price of one piece. */
            'items' => array_map(fn (QuoteChange $change): array => [
                'kind' => $change->kind->value,
                'pack_size_id' => $change->packSizeId,
                'listing_id' => $change->listingId,
                'before_paise' => $change->beforePaise,
                'now_paise' => $change->nowPaise,
            ], $this->resource->changes),
        ];
    }
}
