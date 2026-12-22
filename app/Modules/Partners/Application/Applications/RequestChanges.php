<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\DocumentMark;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\RequestedChange;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * POST /admin/v1/partners/applications/{id}/request-changes: back to the vendor with a reason per item.
 * A file in the list is marked Needs change, so marks and requests always say the same.
 */
final class RequestChanges
{
    public function __construct(
        private readonly ApplicationFlow $flow,
        private readonly CurrentStaffMember $staff,
        private readonly ApplicationAudit $audit,
        private readonly TellApplicant $tell,
    ) {}

    /** @param  non-empty-list<RequestedChange>  $changes */
    public function __invoke(VendorApplication $application, int $submitCount, array $changes): VendorApplication
    {
        return DB::transaction(function () use ($application, $submitCount, $changes): VendorApplication {
            $locked = $this->flow->lock($application, VendorApplicationStatus::ChangesRequested, $submitCount);
            $this->checkFiles($locked, $changes);

            $asked = array_map(fn (RequestedChange $change): ChangeItem => $change->item, $changes);
            foreach ($locked->documents as $document) {
                if (in_array(ChangeItem::from($document->type->value), $asked, true) && $document->mark !== DocumentMark::NeedsChange) {
                    $document->markAs(DocumentMark::NeedsChange, $this->staff->id(), $this->staff->name());
                }
            }

            $this->flow->move($locked, VendorApplicationStatus::ChangesRequested, changes: $changes);
            // The messages are free text from staff: they stay in the history, not in the audit log.
            $this->audit->record('changes_requested', $locked, ['status' => VendorApplicationStatus::Submitted->value], [
                'status' => $locked->status->value,
                'requested_changes' => array_map(fn (RequestedChange $c): string => "{$c->item->label()}: {$c->reason->label()}", $changes),
            ]);
            $this->tell->changesRequested($locked, $changes);

            return $locked;
        });
    }

    /** @param  list<RequestedChange>  $changes */
    private function checkFiles(VendorApplication $application, array $changes): void
    {
        $required = $application->requiredDocuments();
        $asked = [];
        foreach ($changes as $index => $change) {
            $type = $change->item->document();
            if ($type !== null && ! in_array($type, $required, true)) {
                throw ValidationException::withMessages(["changes.{$index}.item" => "{$change->item->label()} is not needed for this business."]);
            }
            $asked[] = $type;
        }

        foreach ($application->documents as $document) {
            // Else the vendor never hears about it, and the application can't be approved later.
            if ($document->mark === DocumentMark::NeedsChange && in_array($document->type, $required, true) && ! in_array($document->type, $asked, true)) {
                $label = ChangeItem::from($document->type->value)->label();
                throw ValidationException::withMessages(['changes' => "{$label} is marked Needs change. Add a reason for it, or mark it OK."]);
            }
        }
    }
}
