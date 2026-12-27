<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Application\Cod\CodView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cash on delivery in a city, or the default.
 *
 * @property CodView $resource
 */
final class CodResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $setting = $this->resource->setting;

        return [
            // Null: the default for every city without its own setting.
            'city_id' => $this->resource->place->id,
            'city_name' => $this->resource->place->name,
            // False: coming soon. Null: the default.
            'city_live' => $this->resource->place->live,
            // Dark stores of the city. Null: the default.
            'stores' => $this->resource->stores,
            // False: the city uses the default.
            'own' => $this->resource->own,
            'enabled' => $setting->enabled,
            // The most to pay in cash, with fees and after a coupon. Exactly this much is still fine.
            'max_order_paise' => $setting->max_order_paise,
            // For the next change. 0: no own setting yet.
            'version' => $this->resource->own ? $setting->version : 0,
            // Null: the system.
            'changed_by_name' => $setting->updated_by_name,
            'changed_at' => $setting->updated_at->toIso8601String(),
            'may_edit' => $this->resource->mayEdit,
            // False: cash can't be switched off here, because nobody could pay.
            'may_switch_off' => $this->resource->onlinePaymentLive,
        ];
    }
}
