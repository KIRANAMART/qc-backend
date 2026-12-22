<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Whole days on which a vendor location takes no orders.
 *
 * @property string $id
 * @property string $location_id
 * @property string $name shown to customers
 * @property Carbon $starts_on first Indian day
 * @property Carbon $ends_on last Indian day, included
 */
final class VendorLocationClosure extends Model
{
    use HasUlids;

    protected $table = 'partners.vendor_location_closures';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d'];
    }
}
