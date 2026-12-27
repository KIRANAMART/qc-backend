<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What we keep of the sales of vendors. The row without a vendor is the default.
 *
 * @property string $id
 * @property string|null $vendor_id
 * @property int $rate_bps hundredths of a percent, 1450 = 14.5%
 * @property int $version
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name null = the system
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class CommissionRate extends Model
{
    use HasUlids;

    protected $table = 'pricing.commission_rates';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['rate_bps' => 'integer', 'version' => 'integer'];
    }
}
