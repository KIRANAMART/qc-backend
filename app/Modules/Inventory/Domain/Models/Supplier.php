<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Inventory\Domain\Enums\SupplyGroup;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Who we buy our own goods from. Not a vendor: a vendor sells its own goods to customers.
 *
 * @property string $id
 * @property int $number
 * @property string $name
 * @property string|null $legal_name
 * @property string|null $gstin
 * @property list<string> $sells see SupplyGroup
 * @property string|null $fssai_number
 * @property string|null $fssai_until Y-m-d
 * @property string|null $drug_licence_number
 * @property string|null $drug_licence_until Y-m-d
 * @property string $contact_name
 * @property string $phone +91XXXXXXXXXX
 * @property string|null $email
 * @property string|null $address
 * @property string|null $city_name
 * @property string|null $pincode
 * @property int $payment_days
 * @property int $lead_days
 * @property int|null $min_order_paise
 * @property bool $active
 * @property int $version
 * @property string|null $created_by_name
 * @property string|null $updated_by_name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Supplier extends Model
{
    use HasUlids;

    protected $table = 'inventory.suppliers';

    protected $guarded = [];

    protected $attributes = ['active' => true, 'version' => 1];

    protected function casts(): array
    {
        return [
            'number' => 'integer', 'sells' => 'array', 'payment_days' => 'integer', 'lead_days' => 'integer',
            'min_order_paise' => 'integer', 'active' => 'boolean', 'version' => 'integer',
        ];
    }

    public function displayNumber(): string
    {
        return sprintf('SU-%06d', $this->number);
    }

    public function sells(SupplyGroup $group): bool
    {
        return in_array($group->value, $this->sells, true);
    }

    /** @return HasMany<SupplierCity, $this> where it delivers */
    public function cities(): HasMany
    {
        return $this->hasMany(SupplierCity::class);
    }

    /** @return HasMany<PurchaseOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
