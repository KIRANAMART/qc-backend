<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Domain\RequestedChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property RequestedChange $resource
 */
final class RequestedChangeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'item' => $this->resource->item,
            'reason' => $this->resource->reason,
            'message' => $this->resource->message,
        ];
    }
}
