<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Documents\ViewLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ViewLink $resource */
final class ViewLinkResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var string Opens the file in the browser. Don't save it: ask for a new one each time. */
            'url' => $this->resource->url,
            /** @var string 5 minutes from now. */
            'expires_at' => $this->resource->expiresAt->toIso8601String(),
        ];
    }
}
