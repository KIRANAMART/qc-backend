<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Pricing\Application\History\LowestPrice;
use App\Modules\Pricing\Domain\Models\PriceChange;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** GET /vendor/v1/pricing/prices/{listing}/history: only the vendor's own prices; a listing of another vendor is a 404. */
final class ShowListingHistory
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsListings $listings,
        private readonly LowestPrice $lowest,
    ) {}

    /** @return array{changes: CursorPaginator<int, PriceChange>, lowest: int|null} */
    public function __invoke(string $listingId, int $perPage): array
    {
        if ($this->listings->ofVendor($this->vendor->shop()->id, [$listingId]) === []) {
            throw new ModelNotFoundException;
        }

        return [
            'changes' => PriceChange::query()->where('listing_id', $listingId)->orderByDesc('changed_at')->orderByDesc('id')->cursorPaginate($perPage)->withQueryString(),
            'lowest' => $this->lowest->ofListing($listingId),
        ];
    }
}
