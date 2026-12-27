<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\CatalogMatch;
use App\Modules\Catalog\Domain\Enums\ProductRequestDecision;
use App\Modules\Catalog\Domain\Enums\ProductRequestRejectReason;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Identity\Contracts\BelongsToVendor;
use Database\Factories\VendorProductRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A product a vendor could not find in the catalog and asks for. What the vendor sent never changes; the status only
 * through Application\ProductRequests\DecideRequest (our staff) and Application\VendorRequests (the vendor).
 *
 * @property string $id
 * @property int $number
 * @property ProductRequestStatus $status
 * @property string $vendor_id
 * @property list<string> $location_ids where the vendor wants to sell it; empty for dark store stock
 * @property string $sent_by_id vendor user
 * @property string $sent_by_name
 * @property Carbon $sent_at
 * @property string|null $vendor_note
 * @property string|null $previous_request_id
 * @property string $name
 * @property string|null $brand_name as the vendor wrote it
 * @property bool $unbranded "No brand" was picked
 * @property string $category_id
 * @property SoldAs $sold_as
 * @property string|null $food_type code of a built in value, e.g. veg
 * @property string|null $storage
 * @property int|null $shelf_life days
 * @property string|null $country_of_origin
 * @property string|null $label_maker
 * @property string|null $label_care
 * @property string|null $label_fssai
 * @property string|null $label_ingredients
 * @property CatalogMatch $match
 * @property ProductRequestDecision|null $decision
 * @property string|null $product_id
 * @property ProductRequestRejectReason|null $reject_reason
 * @property string|null $message to the vendor
 * @property string|null $decided_by_id
 * @property string|null $decided_by_name
 * @property Carbon|null $decided_at
 * @property string|null $withdrawn_by_id vendor user
 * @property string|null $withdrawn_by_name
 * @property Carbon|null $withdrawn_at the vendor took it back
 * @property-read Product|null $product
 * @property-read VendorProductRequest|null $previous
 * @property-read VendorProductRequest|null $next
 * @property-read Collection<int, VendorProductRequestSize> $sizes
 * @property-read Collection<int, VendorProductRequestPhoto> $photos
 */
#[UseFactory(VendorProductRequestFactory::class)]
final class VendorProductRequest extends Model implements BelongsToVendor
{
    /** The attributes a vendor is asked for: column = code of the built in attribute. */
    public const ANSWERS = ['food_type', 'storage', 'shelf_life', 'country_of_origin'];

    /** @use HasFactory<VendorProductRequestFactory> */
    use HasFactory, HasUlids;

    protected $table = 'catalog.product_requests';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => ProductRequestStatus::class,
            'location_ids' => 'array',
            'sent_at' => 'datetime',
            'unbranded' => 'boolean',
            'sold_as' => SoldAs::class,
            'shelf_life' => 'integer',
            'match' => CatalogMatch::class,
            'decision' => ProductRequestDecision::class,
            'reject_reason' => ProductRequestRejectReason::class,
            'decided_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function vendorId(): string
    {
        return $this->vendor_id;
    }

    /** Is there something the vendor can change and send again? Each request can be sent again once, see next(). */
    public function canSendAgain(): bool
    {
        return $this->status === ProductRequestStatus::Withdrawn
            || ($this->status === ProductRequestStatus::Rejected && $this->reject_reason?->canSendAgain() === true);
    }

    /** "NP-000214" */
    public function displayNumber(): string
    {
        return sprintf('NP-%06d', $this->number);
    }

    /** @return BelongsTo<Product, $this> what it became */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<VendorProductRequest, $this> */
    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_request_id');
    }

    /** @return HasOne<VendorProductRequest, $this> the vendor sent it again */
    public function next(): HasOne
    {
        return $this->hasOne(self::class, 'previous_request_id');
    }

    /** @return HasMany<VendorProductRequestSize, $this> */
    public function sizes(): HasMany
    {
        return $this->hasMany(VendorProductRequestSize::class, 'request_id')->orderBy('position');
    }

    /** @return HasMany<VendorProductRequestPhoto, $this> the first one is the main photo */
    public function photos(): HasMany
    {
        return $this->hasMany(VendorProductRequestPhoto::class, 'request_id')->orderBy('position');
    }
}
