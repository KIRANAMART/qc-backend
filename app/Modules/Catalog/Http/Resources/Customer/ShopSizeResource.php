<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\ShopSize;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A pack size that is sold here.
 *
 * @property ShopSize $resource
 */
final class ShopSizeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return self::fields($this->resource);
    }

    /** @return array{id: string, label: string, detail: string|null, mrp_paise: int|null, in_stock: bool, seller: OfferResource} */
    public static function fields(ShopSize $size): array
    {
        return [
            'id' => $size->packSize->id,
            /** @var string "500 ml" */
            'label' => $size->packSize->label(),
            /** @var string|null What else tells it apart: "Kesar". */
            'detail' => $size->detail,
            /** @var int|null Null for loose items. */
            'mrp_paise' => $size->mrpPaise(),
            /** @var bool Somebody has it. It can still be a shop that is closed now, see seller.open_now. */
            'in_stock' => $size->inStock(),
            /** @var OfferResource The seller you get without choosing: can sell now, fastest, then cheapest. */
            'seller' => new OfferResource($size->seller(), $size),
        ];
    }
}
