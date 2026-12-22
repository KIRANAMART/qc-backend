<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Partners\Domain\Casts\ProductGroups;
use App\Modules\Partners\Domain\Enums\BusinessType;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A business that sells on KiranaMart. Made by ApproveApplication only. Its logins are the vendor users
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
 * @property string $contact_name
 * @property string $contact_phone
 * @property string|null $contact_email
 * @property string|null $bank_account_number
 * @property string|null $approved_by_id
 * @property string|null $approved_by_name
 * @property Carbon $approved_at
 */
final class Vendor extends Model implements BelongsToCityOrStore
{
    use HashesTaxIds, HasUlids;

    protected $table = 'partners.vendors';

    protected $guarded = [];

    protected $hidden = ['gstin', 'gstin_hash', 'pan', 'pan_hash', 'fssai_number', 'drug_licence_number',
        'bank_account_name', 'bank_account_number', 'bank_ifsc'];

    protected $attributes = ['status' => 'active'];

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
            'approved_at' => 'datetime',
        ];
    }

    /** "VN-000012" */
    public function displayNumber(): string
    {
        return sprintf('VN-%06d', $this->number);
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
