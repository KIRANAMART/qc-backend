<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A vendor wants to know when this many pieces of a product are left. Without a row there is no warning.
 *
 * @property string $listing_id
 * @property string $vendor_id
 * @property int $low_at
 * @property string $changed_by_name
 * @property Carbon $updated_at
 */
final class ListingLevel extends Model
{
    public $incrementing = false;

    protected $table = 'inventory.listing_levels';

    protected $primaryKey = 'listing_id';

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['low_at' => 'integer'];
    }
}
