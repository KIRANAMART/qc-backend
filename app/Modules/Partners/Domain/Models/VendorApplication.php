<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Partners\Domain\Casts\ProductGroups;
use App\Modules\Partners\Domain\Enums\AddressProofType;
use App\Modules\Partners\Domain\Enums\BusinessType;
use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\DocumentMark;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\RequestedChange;
use Database\Factories\VendorApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * One try of a business to become a vendor. Only Application\Applications\ApplicationFlow changes the status.
 *
 * @property string $id
 * @property int|null $number null until the first submit
 * @property VendorApplicationStatus $status
 * @property int $submit_count 2 or more = "Resubmitted"
 * @property string|null $previous_application_id
 * @property string|null $shop_name
 * @property string|null $legal_name
 * @property BusinessType|null $business_type
 * @property string|null $city_id
 * @property string|null $building_street
 * @property string|null $area
 * @property string|null $pincode
 * @property list<ProductGroup> $sells
 * @property DeliveryMode|null $delivery_mode
 * @property string|null $owner_name
 * @property string $owner_phone +91XXXXXXXXXX, confirmed by OTP
 * @property string|null $owner_email
 * @property string|null $fssai_number
 * @property Carbon|null $fssai_valid_until
 * @property string|null $drug_licence_number
 * @property Carbon|null $drug_licence_valid_until
 * @property string|null $bank_account_name
 * @property string|null $bank_account_number
 * @property string|null $bank_ifsc
 * @property AddressProofType|null $address_proof_type
 * @property list<string> $fixed_items ChangeItem values the vendor changed since staff asked for changes
 * @property Carbon|null $terms_accepted_at
 * @property Carbon|null $submitted_at the last submit
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, VendorApplicationDocument> $documents
 * @property-read Collection<int, VendorApplicationEvent> $events
 * @property-read VendorApplicationEvent|null $latestEvent
 * @property-read Vendor|null $vendor
 * @property-read VendorApplication|null $previousApplication
 */
#[UseFactory(VendorApplicationFactory::class)]
final class VendorApplication extends Model implements BelongsToCityOrStore
{
    /** @use HasFactory<VendorApplicationFactory> */
    use HasFactory, HashesTaxIds, HasUlids;

    protected $table = 'partners.vendor_applications';

    /** What the vendor types. Number, status and submit count are set by ApplicationFlow. */
    protected $fillable = ['shop_name', 'legal_name', 'business_type', 'city_id', 'building_street', 'area', 'pincode',
        'sells', 'delivery_mode', 'owner_name', 'owner_phone', 'owner_email', 'gstin', 'pan', 'fssai_number',
        'fssai_valid_until', 'drug_licence_number', 'drug_licence_valid_until', 'bank_account_name',
        'bank_account_number', 'bank_ifsc', 'address_proof_type'];

    protected $hidden = ['gstin', 'gstin_hash', 'pan', 'pan_hash', 'fssai_number', 'drug_licence_number',
        'bank_account_name', 'bank_account_number', 'bank_ifsc'];

    protected $attributes = ['status' => 'draft', 'submit_count' => 0, 'sells' => '[]', 'fixed_items' => '[]'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => VendorApplicationStatus::class,
            'submit_count' => 'integer',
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
            'address_proof_type' => AddressProofType::class,
            'fixed_items' => 'array',
            'terms_accepted_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /** "VA-000131"; null for a draft. */
    public function displayNumber(): ?string
    {
        return $this->number === null ? null : sprintf('VA-%06d', $this->number);
    }

    /** @return list<DocumentType> */
    public function requiredDocuments(): array
    {
        return DocumentType::requiredFor($this->sells);
    }

    /** How many of the required files staff marked OK. */
    public function documentsOk(): int
    {
        $required = $this->requiredDocuments();

        return $this->documents
            ->filter(fn (VendorApplicationDocument $document): bool => $document->mark === DocumentMark::Ok
                && in_array($document->type, $required, true))
            ->count();
    }

    public function allDocumentsOk(): bool
    {
        return $this->documentsOk() === count($this->requiredDocuments());
    }

    /** The vendor may type and upload: a draft, or staff asked for changes. */
    public function isEditable(): bool
    {
        return $this->status->canBecome(VendorApplicationStatus::Submitted);
    }

    /**
     * What staff asked for last. Empty unless the application waits for changes.
     *
     * @return list<RequestedChange>
     */
    public function requestedChanges(): array
    {
        return $this->status === VendorApplicationStatus::ChangesRequested ? $this->latestEvent?->changes() ?? [] : [];
    }

    /**
     * What the vendor may change now. A draft: everything. While changes are requested: the asked items, and
     * every needed file that is missing (when "What you sell" changed, a new licence is needed).
     *
     * @return list<ChangeItem>
     */
    public function openItems(): array
    {
        if ($this->status === VendorApplicationStatus::Draft) {
            return ChangeItem::cases();
        }
        if ($this->status !== VendorApplicationStatus::ChangesRequested) {
            return [];
        }

        $asked = array_map(fn (RequestedChange $change): ChangeItem => $change->item, $this->requestedChanges());
        $fixed = array_map(ChangeItem::from(...), $this->fixed_items);
        $missing = array_map(ChangeItem::forDocument(...), array_filter(
            $this->requiredDocuments(), fn (DocumentType $type): bool => $this->currentDocument($type) === null));

        return array_values(array_filter(ChangeItem::cases(), fn (ChangeItem $item): bool => in_array($item, [...$asked, ...$fixed, ...$missing], true)));
    }

    public function currentDocument(DocumentType $type): ?VendorApplicationDocument
    {
        return $this->documents->firstWhere('type', $type);
    }

    /** The vendor changed this item after staff asked for changes. */
    public function markFixed(ChangeItem $item): void
    {
        if ($this->status === VendorApplicationStatus::ChangesRequested) {
            $this->fixed_items = array_values(array_unique([...$this->fixed_items, $item->value]));
        }
    }

    /**
     * Newest file of each kind. Older versions are not in it.
     *
     * @return HasMany<VendorApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(VendorApplicationDocument::class, 'application_id')->whereNull('replaced_at');
    }

    /** @return HasMany<VendorApplicationEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(VendorApplicationEvent::class, 'application_id')->orderByDesc('id');
    }

    /** @return HasOne<VendorApplicationEvent, $this> */
    public function latestEvent(): HasOne
    {
        return $this->hasOne(VendorApplicationEvent::class, 'application_id')->latestOfMany('id');
    }

    /** @return HasOne<Vendor, $this> */
    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class, 'application_id');
    }

    /** @return BelongsTo<VendorApplication, $this> */
    public function previousApplication(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_application_id');
    }

    /**
     * Everything except drafts.
     *
     * @param  Builder<VendorApplication>  $query
     * @return Builder<VendorApplication>
     */
    public function scopeVisibleToStaff(Builder $query): Builder
    {
        return $query->whereIn('status', VendorApplicationStatus::visibleToStaff());
    }

    public function staffScopeCityId(): string
    {
        return (string) $this->city_id;
    }

    public function staffScopeStoreId(): ?string
    {
        return null;
    }
}
