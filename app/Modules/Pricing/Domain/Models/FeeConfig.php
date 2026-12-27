<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Settings\DeliveryFees;
use App\Modules\Pricing\Domain\Settings\ExtraCharges;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One set of fees for all cities, a city or a store. Of the two kinds only the own columns are filled.
 *
 * @property string $id
 * @property FeeKind $kind
 * @property RuleScope $scope_type
 * @property string|null $scope_id
 * @property non-empty-list<array{from_paise: int, fee_paise: int}>|null $slabs
 * @property int|null $free_from_paise
 * @property bool|null $small_cart_on
 * @property int|null $small_cart_below_paise
 * @property int|null $small_cart_fee_paise
 * @property bool|null $handling_on
 * @property int|null $handling_fee_paise
 * @property int $version
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name null = the system
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class FeeConfig extends Model
{
    use HasUlids;

    protected $table = 'pricing.fee_configs';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'kind' => FeeKind::class, 'scope_type' => RuleScope::class, 'slabs' => 'array', 'free_from_paise' => 'integer',
            'small_cart_on' => 'boolean', 'small_cart_below_paise' => 'integer', 'small_cart_fee_paise' => 'integer',
            'handling_on' => 'boolean', 'handling_fee_paise' => 'integer', 'version' => 'integer',
        ];
    }

    public function fees(): DeliveryFees|ExtraCharges
    {
        return $this->kind === FeeKind::Delivery
            ? DeliveryFees::fromArray(['slabs' => $this->slabs ?? throw new LogicException('Delivery fees without steps.'), 'free_from_paise' => $this->free_from_paise])
            : new ExtraCharges((bool) $this->small_cart_on, (int) $this->small_cart_below_paise, (int) $this->small_cart_fee_paise, (bool) $this->handling_on, (int) $this->handling_fee_paise);
    }
}
