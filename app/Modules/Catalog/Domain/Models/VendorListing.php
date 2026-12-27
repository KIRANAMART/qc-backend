<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToVendor;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A vendor sells this pack size at this location. Price is in the Pricing module, stock in Inventory. New ones are made
 * only by Application\Listings\SaveListings; the status comes from ListingQuery.
 *
 * @property string $id
 * @property string $vendor_id
 * @property string|null $location_id null = the vendor keeps its stock in our dark stores
 * @property string $variant_id
 * @property string|null $product_request_id the request it came from; null = picked from the catalog
 * @property Carbon|null $paused_at
 * @property string|null $paused_by_id vendor user
 * @property string|null $paused_by_name
 * @property Carbon|null $price_set_at
 * @property Carbon|null $stock_set_at
 * @property string|null $added_by_id vendor user
 * @property string|null $added_by_name
 * @property Carbon $created_at
 * @property-read ProductVariant $variant
 */
final class VendorListing extends Model implements BelongsToVendor
{
    use HasUlids;

    protected $table = 'catalog.vendor_listings';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['paused_at' => 'datetime', 'price_set_at' => 'datetime', 'stock_set_at' => 'datetime'];
    }

    public function vendorId(): string
    {
        return $this->vendor_id;
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
