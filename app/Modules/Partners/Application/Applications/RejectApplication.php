<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Enums\RejectReason;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/partners/applications/{id}/reject: final. The business may start a new application. */
final class RejectApplication
{
    public function __construct(
        private readonly ApplicationFlow $flow,
        private readonly ApplicationAudit $audit,
        private readonly TellApplicant $tell,
    ) {}

    public function __invoke(VendorApplication $application, int $submitCount, RejectReason $reason, ?string $note): VendorApplication
    {
        return DB::transaction(function () use ($application, $submitCount, $reason, $note): VendorApplication {
            $locked = $this->flow->lock($application, VendorApplicationStatus::Rejected, $submitCount);

            $this->flow->move($locked, VendorApplicationStatus::Rejected, rejectReason: $reason, note: $note);
            $this->audit->record('rejected', $locked, ['status' => VendorApplicationStatus::Submitted->value],
                ['status' => $locked->status->value, 'note' => $note], $reason->label());
            $this->tell->rejected($locked, $reason);

            return $locked;
        });
    }
}
