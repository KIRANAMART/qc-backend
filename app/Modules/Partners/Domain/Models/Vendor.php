<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Partners\Domain\Casts\ProductGroups;
use App\Modules\Partners\Domain\Enums\BusinessType;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A business that sells on KiranaMart. Made by ApproveApplication only; never deleted in Release 1. Its logins are the vendor users
 * of the Identity module (vendor_id there = id here).
 *
 * @property string $id
 * @property int $number
 * @property string $application_id
 * @property VendorStatus $status
 * @property string $shop_name
 * @property string $legal_name
 * @property BusinessType $business_type
 * @property string $city_id
 * @property list<ProductGroup> $sells
 * @property DeliveryMode $delivery_mode
 * @property string $building_street
 * @property string $area
 * @property string $pincode
 * @property string $contact_name
 * @property string $contact_phone
 * @property string|null $contact_email
 * @property string|null $fssai_number
 * @property Carbon|null $fssai_valid_until last day, included
 * @property string|null $drug_licence_number
 * @property Carbon|null $drug_licence_valid_until last day, included
 * @property string|null $bank_account_name
 * @property string|null $bank_account_number
 * @property string|null $bank_ifsc
 * @property int $version
 * @property string|null $approved_by_id
 * @property string|null $approved_by_name
 * @property Carbon $approved_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read VendorApplication $application
 * @property-read VendorEvent|null $latestSuspension
 * @property-read int|null $locations_count
 * @property-read int|null $ready_locations_count
 * @property-read int|null $open_locations_count
 */
#[UseFactory(VendorFactory::class)]
final class Vendor extends Model implements BelongsToCityOrStore
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory, HashesTaxIds, HasUlids;

    protected $table = 'partners.vendors';

    protected $guarded = [];

    protected $hidden = ['gstin', 'gstin_hash', 'pan', 'pan_hash', 'fssai_number', 'drug_licence_number',
        'bank_account_name', 'bank_account_number', 'bank_ifsc'];

    protected $attributes = ['status' => 'active', 'version' => 1];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => VendorStatus::class,
            'business_type' => BusinessType::class,
            'sells' => ProductGroups::class,
            'delivery_mode' => DeliveryMode::class,
            'gstin' => 'encrypted',
            'pan' => 'encrypted',
            'fssai_number' => 'encrypted',
            'fssai_valid_until' => 'date:Y-m-d',
            'drug_licence_number' => 'encrypted',
            'drug_licence_valid_until' => 'date:Y-m-d',
            'bank_account_name' => 'encrypted',
            'bank_account_number' => 'encrypted',
            'bank_ifsc' => 'encrypted',
            'version' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    /** "VN-000012" */
    public function displayNumber(): string
    {
        return sprintf('VN-%06d', $this->number);
    }

    /** The first day a licence that this vendor needs stops, null when it needs none. */
    public function nextLicenceEnd(): ?Carbon
    {
        $needed = DocumentType::requiredFor($this->sells);

        return collect([
            in_array(DocumentType::FssaiLicence, $needed, true) ? $this->fssai_valid_until : null,
            in_array(DocumentType::DrugLicence, $needed, true) ? $this->drug_licence_valid_until : null,
        ])->filter()->sort()->first();
    }

    /** @return BelongsTo<VendorApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(VendorApplication::class);
    }

    /** @return HasMany<VendorEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(VendorEvent::class)->orderByDesc('id');
    }

    /**
     * Why it is suspended, while the status is suspended.
     *
     * @return HasOne<VendorEvent, $this>
     */
    public function latestSuspension(): HasOne
    {
        return $this->hasOne(VendorEvent::class)->ofMany(['id' => 'max'],
            fn (Builder $query) => $query->where('type', VendorEventType::Suspended));
    }

    /** @return HasMany<VendorLocation, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(VendorLocation::class);
    }

    /**
     * Adds locations_count, ready_locations_count and open_locations_count.
     *
     * @param  Builder<Vendor>  $query
     * @return Builder<Vendor>
     */
    public function scopeWithLocationCounts(Builder $query): Builder
    {
        $location = new VendorLocation;

        return $query->withCount([
            'locations',
            /** @param Builder<VendorLocation> $locations */
            'locations as ready_locations_count' => fn (Builder $locations) => $location->scopeReady($locations),
            /** @param Builder<VendorLocation> $locations */
            'locations as open_locations_count' => fn (Builder $locations) => $location->scopeOpen($locations),
        ]);
    }

    public function staffScopeCityId(): string
    {
        return $this->city_id;
    }

    public function staffScopeStoreId(): ?string
    {
        return null;
    }
}
