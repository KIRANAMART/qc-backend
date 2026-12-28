<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Customer;

use App\Modules\Inventory\Application\Alerts\AlertView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One "back in stock" message.
 *
 * @property AlertView $resource
 */
final class StockAlertResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $alert = $this->resource->alert;
        $packSize = $this->resource->packSize;

        return [
            'id' => $alert->id,
            /** @var 'waiting'|'sent'|'ended' ended = it did not come back in time. */
            'status' => match (true) {
                $alert->sent_at !== null => 'sent',
                $alert->isWaiting() => 'waiting',
                default => 'ended',
            },
            /** Email only for customers without a confirmed mobile number. */
            'channel' => $alert->channel,
            /** @var string|null "Home" */
            'place_name' => $alert->place_name,
            /** @var string The store that serves the address the customer asked for. */
            'store_id' => $alert->store_id,
            'asked_at' => $alert->asked_at->toIso8601String(),
            'ends_at' => $alert->ends_at->toIso8601String(),
            /** @var string|null */
            'sent_at' => $alert->sent_at?->toIso8601String(),
            /** @var string */
            'pack_size_id' => $alert->pack_size_id,
            /** @var array{product_number: string, name: string, label: string, detail: string|null, image: array{thumb: string, card: string, full: string}|null}|null */
            'product' => $packSize === null ? null : [
                'product_number' => $packSize->productNumber,
                'name' => $packSize->productName,
                'label' => $packSize->sizeLabel,
                'detail' => $packSize->detail,
                'image' => $this->resource->picture,
            ],
        ];
    }
}
