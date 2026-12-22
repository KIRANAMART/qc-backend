<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Registration\RegistrationDetail;
use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\ChangeReason;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Enums\RegistrationStep;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use App\Modules\Partners\Domain\RequestedChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The vendor's own application, for the form and for the status page. The field names in each step are the
 * ones you send back to save that step.
 *
 * @property RegistrationDetail $resource
 */
final class OwnApplicationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $application = $this->resource->application;
        $required = $application->requiredDocuments();
        $rejected = $application->status === VendorApplicationStatus::Rejected ? $application->latestEvent : null;

        return [
            'id' => $application->id,
            /** @var string|null "VA-000131"; null until the first submit. */
            'number' => $application->displayNumber(),
            'status' => $application->status,
            /** @var int 2 or more with status submitted = "Sent again". */
            'submit_count' => $application->submit_count,
            'submitted_at' => $application->submitted_at?->toIso8601String(),
            /** @var string The last save. */
            'saved_at' => $application->updated_at->toIso8601String(),

            /** @var list<RegistrationStep> */
            'complete_steps' => $this->resource->completeSteps,
            /** @var 'business'|'owner'|'documents'|'bank'|'review'|null Go on here. Null when it is not a draft. */
            'next_step' => $this->resource->nextStep(),
            /** @var list<ChangeItem> What can change now: everything in a draft, the asked items while changes are requested, else nothing. */
            'open_items' => $this->resource->openItems,

            'business' => [
                'shop_name' => $application->shop_name,
                'legal_name' => $application->legal_name,
                'business_type' => $application->business_type,
                'city_id' => $application->city_id,
                'city_name' => $this->resource->city?->name,
                'building_street' => $application->building_street,
                'area' => $application->area,
                'pincode' => $application->pincode,
                'sells' => $application->sells,
                'delivery_mode' => $application->delivery_mode,
            ],
            'owner' => [
                'owner_name' => $application->owner_name,
                /** @var string Confirmed with a code. Can't change. */
                'owner_phone' => $application->owner_phone,
                'owner_email' => $application->owner_email,
            ],
            'documents' => [
                /** @var string|null Capitals: "29ABCDE1234F1Z5". */
                'gstin' => $application->gstin,
                /** @var string|null */
                'pan' => $application->pan,
                'fssai_number' => $application->fssai_number,
                'fssai_valid_until' => $application->fssai_valid_until?->toDateString(),
                'address_proof_type' => $application->address_proof_type,
                'drug_licence_number' => $application->drug_licence_number,
                'drug_licence_valid_until' => $application->drug_licence_valid_until?->toDateString(),
            ],
            'bank' => [
                'bank_account_name' => $application->bank_account_name,
                /** @var string|null Always masked: "••••••••4321". */
                'bank_account_number' => Masked::number($application->bank_account_number),
                'bank_ifsc' => $application->bank_ifsc,
            ],

            /** @var list<DocumentType> The files this business must send. bank_proof belongs to the bank step. */
            'required_files' => $required,
            /** The newest file of each required kind. */
            'files' => OwnApplicationDocumentResource::collection($application->documents
                ->filter(fn (VendorApplicationDocument $document): bool => in_array($document->type, $required, true))
                ->sortBy(fn (VendorApplicationDocument $document): int|false => array_search($document->type, $required, true))
                ->values()),

            /** @var list<array{item: ChangeItem, reason: ChangeReason, message: string|null, fixed: bool}> What staff asked for, word for word. fixed = the vendor changed it since. */
            'requested_changes' => array_map(fn (RequestedChange $change): array => [
                ...$change->toArray(),
                'fixed' => in_array($change->item->value, $application->fixed_items, true),
            ], $application->requestedChanges()),
            'reject_reason' => $rejected?->reject_reason,
            /** @var string|null When it was approved or rejected. */
            'decided_at' => $application->status->isFinal() ? $application->latestEvent?->happened_at->toIso8601String() : null,
            /** Newest first. */
            'history' => OwnApplicationEventResource::collection($application->events),
        ];
    }
}
