<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\Listings\ChangedListings;
use App\Modules\Catalog\Application\Listings\ListingException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ChangedListings $resource */
final class ChangedListingsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // Ids that are as you asked now.
            'done' => $this->resource->done,
            /** @var list<array{listing_id: string, code: string, message: string}> The others stay as they were. */
            'failed' => self::failures($this->resource->failed),
        ];
    }

    /**
     * @param  array<string, ListingException>  $failed
     * @return list<array{listing_id: string, code: string, message: string}>
     */
    public static function failures(array $failed): array
    {
        return array_map(fn (string $id, ListingException $problem): array => [
            'listing_id' => $id, 'code' => $problem->problemCode(), 'message' => $problem->getMessage(),
        ], array_keys($failed), array_values($failed));
    }
}
