<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The number is on the list.
 *
 * @property bool $resource
 */
final class ServiceRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var bool True only for a signed-in customer whose own verified mobile was on the list before. Always false for others. */
            'already_requested' => $this->resource,
        ];
    }
}
