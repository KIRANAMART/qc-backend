<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Batches\StoreExpiry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property StoreExpiry $resource */
final class StoreExpiryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$store, $tabs] = [$this->resource->store, $this->resource->tabs];

        return [
            /** @var array{id: string, code: string, name: string} */
            'store' => ['id' => $store->id, 'code' => $store->code, 'name' => $store->name],
            /** @var array{batches: int, pieces: int, value_paise: int} The last day to sell is near. Values at cost. */
            'soon' => $tabs['soon'],
            /** @var array{batches: int, pieces: int, value_paise: int} It is over. */
            'take_off' => $tabs['take_off'],
            /** @var array{batches: int, pieces: int, value_paise: int} */
            'no_date' => $tabs['no_date'],
        ];
    }
}
