<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Customer;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Inventory\Application\Availability\ShowStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What one seller has. Never add up the numbers of sellers.
 *
 * @property Offer $resource
 */
final class SellerStockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $stock = ShowStock::of($this->resource->stock);

        return [
            /** @var string|null For the cart. Null = our own store sells it. */
            'listing_id' => $this->resource->listingId,
            /** @var bool False = the seller is closed now. That is not out of stock. */
            'open_now' => $this->resource->openNow,
            'state' => $stock->state,
            /** @var int|null For "Only 3 left". Null when there are more or none. */
            'left' => $stock->left,
            /** @var int The most that one order can have: the stock or the limit per order, whatever is lower. */
            'most' => $stock->most,
        ];
    }
}
