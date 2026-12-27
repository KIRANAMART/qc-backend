<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Application\Commission\DefaultRateView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The commission of every vendor without its own rate.
 *
 * @property DefaultRateView $resource
 */
final class DefaultRateResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $rate = $this->resource->rate;

        return [
            /** @var float Of the selling price with GST. */
            'percent' => $rate->rate_bps / 100,
            // GST that comes on top of the commission.
            'gst_percent' => (int) config('pricing.settings.commission_gst_percent'),
            'vendors' => $this->resource->vendors,
            // They get an SMS and an email when it changes.
            'vendors_on_default' => $this->resource->vendorsOnDefault,
            'version' => $rate->version,
            // Null: the system.
            'changed_by_name' => $rate->updated_by_name,
            'changed_at' => $rate->updated_at->toIso8601String(),
        ];
    }
}
