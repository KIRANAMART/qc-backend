<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use Database\Factories\VendorPriceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The price of a vendor listing. Written only by Application\VendorPrices\WriteVendorPrices.
 *
 * @property string $id
 * @property string $listing_id
 * @property string $vendor_id
 * @property string|null $location_id
 * @property string $pack_size_id
 * @property string $product_id
 * @property int $price_paise
 * @property int $mrp_paise when the price was set
 * @property Carbon $started_at
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UseFactory(VendorPriceFactory::class)]
final class VendorPrice extends Model
{
    /** @use HasFactory<VendorPriceFactory> */
    use HasFactory, HasUlids;

    protected $table = 'pricing.vendor_prices';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['price_paise' => 'integer', 'mrp_paise' => 'integer', 'started_at' => 'datetime', 'version' => 'integer'];
    }
}
