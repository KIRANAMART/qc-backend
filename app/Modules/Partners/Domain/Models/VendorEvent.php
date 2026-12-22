<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use App\Modules\Partners\Domain\Enums\SuspendReason;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Something that staff or the vendor itself changed. Append-only. The approval is on the vendor itself (approved_at).
 *
 * @property string $id
 * @property string $vendor_id
 * @property VendorEventType $type
 * @property list<string>|null $changed_fields only for edited and location_edited
 * @property string|null $location_name only for the location types, as it was then
 * @property SuspendReason|null $reason only for suspended
 * @property string|null $note staff only
 * @property string|null $staff_id null when the vendor did it
 * @property string|null $by_name
 * @property Carbon $happened_at
 */
final class VendorEvent extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'partners.vendor_events';

    protected $fillable = ['vendor_id', 'type', 'changed_fields', 'location_name', 'reason', 'note', 'staff_id', 'by_name', 'happened_at'];

    protected function casts(): array
    {
        return [
            'type' => VendorEventType::class,
            'changed_fields' => 'array',
            'reason' => SuspendReason::class,
            'happened_at' => 'datetime',
        ];
    }
}
