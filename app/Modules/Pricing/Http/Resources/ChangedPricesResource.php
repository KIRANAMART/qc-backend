<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Prices\ChangedPrices;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ChangedPrices $resource */
final class ChangedPricesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'done' => $this->resource->done,
            // These stay as they were.
            'failed' => $this->resource->failed,
        ];
    }
}
