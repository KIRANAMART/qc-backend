<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A vendor sells this pack size at this location. Customers see it only with a price and stock.
 *
 * KAN-406 makes the rows when staff approve a request. KAN-371 adds the rest: pause, remove, browse and add.
 *
 * @property string $id
 * @property string $vendor_id
 * @property string|null $location_id null = the vendor keeps its stock in our dark store
 * @property string $variant_id
 * @property string|null $product_request_id
 * @property-read ProductVariant $variant
 */
final class VendorListing extends Model
{
    use HasUlids;

    protected $table = 'catalog.vendor_listings';

    protected $guarded = [];

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
