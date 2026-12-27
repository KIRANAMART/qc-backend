<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\ShopSize;
use App\Modules\Catalog\Contracts\Listings\Offer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One seller of a pack size, with its price.
 *
 * @property Offer $resource
 */
final class OfferResource extends JsonResource
{
    public function __construct(Offer $offer, private readonly ShopSize $size)
    {
        parent::__construct($offer);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $offer = $this->resource;
        $perUnit = $this->size->unitPrice($offer);

        return [
            /** @var string|null Null = our own store sells it. */
            'vendor_id' => $offer->vendorId,
            /** @var string|null For the cart. Null = our own store sells it. */
            'listing_id' => $offer->listingId,
            /** @var string Name of the shop, or of our store ("Indiranagar"). */
            'name' => $offer->sellerName,
            /** @var bool Our riders bring it. Also true for vendors that keep their stock in our store. */
            'from_our_store' => $offer->fromOurStore(),
            /** @var int|null From order to door. Null while our store is closed. */
            'delivery_minutes' => $offer->deliveryMinutes,
            /** @var bool Takes orders right now. */
            'open_now' => $offer->openNow,
            /** @var int Including GST. */
            'price_paise' => $offer->pricePaise,
            /** @var int Below MRP, rounded down. Show it from 5. */
            'off_percent' => $this->size->offPercent($offer),
            /** @var array{paise: int, per: '100 g'|'kg'|'100 ml'|'l'|'piece'|'pack'}|null Null when it would only repeat the price. */
            'unit_price' => $perUnit === null ? null : ['paise' => $perUnit->paise, 'per' => $perUnit->per],
        ];
    }
}
