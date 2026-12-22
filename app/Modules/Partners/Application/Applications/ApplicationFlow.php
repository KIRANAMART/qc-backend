<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Partners\Domain\Enums\RejectReason;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationEvent;
use App\Modules\Partners\Domain\RequestedChange;

/**
 * The only place that changes the status of an application. Both steps run in the caller's transaction:
 * lock() takes the row and checks the state machine, move() saves the new status with its history row.
 * Two people who decide at the same time wait for each other, and the second one gets a 409.
 */
final class ApplicationFlow
{
    public function __construct(private readonly CurrentStaffMember $staff) {}

    /**
     * @param  int|null  $submitCount  the version the staff member looked at; null when the vendor acts
     */
    public function lock(VendorApplication $application, VendorApplicationStatus $to, ?int $submitCount = null): VendorApplication
    {
        $locked = VendorApplication::query()->lockForUpdate()->findOrFail($application->id);

        if (! $locked->status->canBecome($to)) {
            throw ApplicationException::notPossible($locked->status, $locked->latestEvent?->by_name);
        }

        if ($submitCount !== null && $submitCount !== $locked->submit_count) {
            throw ApplicationException::sentAgain();
        }

        return $locked;
    }

    /** @param  list<RequestedChange>  $changes */
    public function move(
        VendorApplication $locked,
        VendorApplicationStatus $to,
        array $changes = [],
        ?RejectReason $rejectReason = null,
        ?string $note = null,
    ): VendorApplicationEvent {
        $from = $locked->status;
        if (! $from->canBecome($to)) {
            throw ApplicationException::notPossible($from, null);
        }

        $locked->status = $to;
        $locked->save();

        $byVendor = $to === VendorApplicationStatus::Submitted;

        return VendorApplicationEvent::query()->create([
            'application_id' => $locked->id,
            'from_status' => $from,
            'to_status' => $to,
            'submit_count' => $locked->submit_count,
            'requested_changes' => $changes === [] ? null : array_map(fn (RequestedChange $change): array => $change->toArray(), $changes),
            'reject_reason' => $rejectReason,
            'note' => $note,
            'staff_id' => $byVendor ? null : $this->staff->id(),
            'by_name' => $byVendor ? $locked->owner_name : $this->staff->name(),
            'happened_at' => now(),
        ]);
    }
}
