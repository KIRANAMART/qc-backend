<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use App\Modules\Partners\Domain\Enums\RejectReason;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\RequestedChange;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One change of status of an application. Append-only.
 *
 * @property string $id
 * @property string $application_id
 * @property VendorApplicationStatus $from_status
 * @property VendorApplicationStatus $to_status
 * @property int $submit_count
 * @property list<array{item: string, reason: string, message: string|null}>|null $requested_changes
 * @property RejectReason|null $reject_reason
 * @property string|null $note staff only
 * @property string|null $staff_id null when the vendor did it
 * @property string|null $by_name
 * @property Carbon $happened_at
 */
final class VendorApplicationEvent extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'partners.vendor_application_events';

    protected $fillable = ['application_id', 'from_status', 'to_status', 'submit_count', 'requested_changes',
        'reject_reason', 'note', 'staff_id', 'by_name', 'happened_at'];

    protected function casts(): array
    {
        return [
            'from_status' => VendorApplicationStatus::class,
            'to_status' => VendorApplicationStatus::class,
            'submit_count' => 'integer',
            'requested_changes' => 'array',
            'reject_reason' => RejectReason::class,
            'happened_at' => 'datetime',
        ];
    }

    /** @return list<RequestedChange> */
    public function changes(): array
    {
        return array_map(RequestedChange::fromArray(...), $this->requested_changes ?? []);
    }
}
