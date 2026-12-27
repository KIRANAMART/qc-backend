<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\Rounding;
use App\Modules\Pricing\Domain\Enums\RuleMethod;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\RuleTarget;
use Database\Factories\PriceRuleFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * How the price is worked out for everything, a category or a brand, in all stores, a city or one store.
 *
 * @property string $id
 * @property string $name
 * @property RuleTarget $applies_to
 * @property string|null $target_id
 * @property RuleScope $scope_type
 * @property string|null $scope_id
 * @property RuleMethod $method
 * @property int $percent_bps hundredths of a percent, 1250 = 12.5%
 * @property Rounding $rounding
 * @property bool $active
 * @property int $version
 * @property string|null $created_by_id
 * @property string|null $created_by_name
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UseFactory(PriceRuleFactory::class)]
final class PriceRule extends Model
{
    /** @use HasFactory<PriceRuleFactory> */
    use HasFactory, HasUlids;

    protected $table = 'pricing.price_rules';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'applies_to' => RuleTarget::class,
            'scope_type' => RuleScope::class,
            'method' => RuleMethod::class,
            'percent_bps' => 'integer',
            'rounding' => Rounding::class,
            'active' => 'boolean',
            'version' => 'integer',
        ];
    }
}
