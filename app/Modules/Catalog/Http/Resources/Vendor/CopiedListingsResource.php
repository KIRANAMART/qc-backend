<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\Listings\CopiedListings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property CopiedListings $resource */
final class CopiedListingsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // The new listings, and which one each was copied from. They have no price or stock yet.
            'added' => $this->resource->added,
            // Places where you sold it already.
            'already_there' => $this->resource->alreadyThere,
            /** @var list<array{listing_id: string, code: string, message: string}> */
            'failed' => ChangedListingsResource::failures($this->resource->failed),
        ];
    }
}
