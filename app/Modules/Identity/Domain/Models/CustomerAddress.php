<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Domain\Enums\AddressLabel;
use App\Support\Geo\GeoPoint;
use App\Support\Geo\PostgisPoint;
use Database\Factories\CustomerAddressFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A saved delivery address. Orders copy it, so changing or deleting one never changes an order.
 *
 * @property string $id
 * @property string $customer_id
 * @property AddressLabel $label
 * @property string|null $custom_label
 * @property string $house
 * @property string $building_street
 * @property string|null $landmark
 * @property string $area
 * @property string|null $city
 * @property string $pincode
 * @property GeoPoint $location
 * @property string $receiver_name
 * @property string $receiver_phone
 * @property bool $is_default
 * @property Carbon|null $last_used_at
 * @property string|null $city_id
 * @property string|null $store_id
 * @property string|null $not_serviceable_reason
 * @property Carbon $serviceability_checked_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UseFactory(CustomerAddressFactory::class)]
final class CustomerAddress extends Model
{
    /** @use HasFactory<CustomerAddressFactory> */
    use HasFactory, HasUlids;

    protected $table = 'identity.customer_addresses';

    /** Not the owner and not the default flag: those are set by the actions only. */
    protected $fillable = [
        'label', 'custom_label', 'house', 'building_street', 'landmark', 'area', 'city', 'pincode',
        'location', 'receiver_name', 'receiver_phone',
    ];

    protected $attributes = ['is_default' => false];

    protected function casts(): array
    {
        return [
            'label' => AddressLabel::class,
            'location' => PostgisPoint::class,
            'is_default' => 'boolean',
            'last_used_at' => 'datetime',
            'serviceability_checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Every query of the address book starts here, so nobody reaches the address of someone else.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOwnedBy(Builder $query, string $customerId): void
    {
        $query->where('customer_id', $customerId);
    }

    /**
     * Default first, then the last used one, then the newest.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInBookOrder(Builder $query): void
    {
        $query->orderByDesc('is_default')->orderByRaw('last_used_at desc nulls last')->orderByDesc('id');
    }
}
