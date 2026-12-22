<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Applications\ApplicationDetail;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A vendor application as the review page needs it.
 *
 * @property ApplicationDetail $resource
 */
final class VendorApplicationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $application = $this->resource->application;
        $full = $this->resource->canDecide;
        $number = fn (?string $value): ?string => $full ? $value : Masked::number($value);
        $required = $application->requiredDocuments();
        $waiting = $application->status === VendorApplicationStatus::Submitted;
        $previous = $application->previousApplication;

        return [
            'id' => $application->id,
            /** @var string "VA-000131" */
            'number' => (string) $application->displayNumber(),
            'status' => $application->status,
            /** @var int Send it back when you decide. 2 or more with status submitted = "Resubmitted". */
            'submit_count' => $application->submit_count,
            'submitted_at' => $application->submitted_at?->toIso8601String(),
            /** @var bool You may mark files and decide, and the application waits for a decision. */
            'can_decide' => $full && $waiting,
            /** @var bool Every file is ok and no other vendor uses the GSTIN or PAN. */
            'can_approve' => $full && $waiting && $application->allDocumentsOk() && $this->resource->checks['tax_ids_unused'],
            /** @var bool Tax, licence, bank and contact details are masked for you. */
            'private_masked' => ! $full,

            'business' => [
                'shop_name' => $application->shop_name,
                'legal_name' => $application->legal_name,
                'type' => $application->business_type,
                'city' => [
                    'id' => (string) $application->city_id,
                    'name' => $this->resource->city?->name,
                    'state' => $this->resource->city?->state,
                ],
                'building_street' => $application->building_street,
                'area' => $application->area,
                'pincode' => $application->pincode,
                'sells' => $application->sells,
                'delivery_mode' => $application->delivery_mode,
                'gstin' => $number($application->gstin),
                'pan' => $number($application->pan),
                'fssai_number' => $number($application->fssai_number),
                'fssai_valid_until' => $application->fssai_valid_until?->toDateString(),
                /** What the address proof is. */
                'address_proof_type' => $application->address_proof_type,
                'drug_licence_number' => $number($application->drug_licence_number),
                'drug_licence_valid_until' => $application->drug_licence_valid_until?->toDateString(),
            ],
            'owner' => [
                'name' => $application->owner_name,
                /** @var string Confirmed with a code. Becomes the owner's login. */
                'phone' => $full ? $application->owner_phone : Masked::phone($application->owner_phone),
                'email' => $full ? $application->owner_email : Masked::email($application->owner_email),
            ],
            'bank_account' => [
                'name' => $full ? $application->bank_account_name : Masked::name($application->bank_account_name),
                /** @var string|null Always masked. The full number: reveal-bank-account. */
                'account_number' => Masked::number($application->bank_account_number),
                'ifsc' => $number($application->bank_ifsc),
            ],

            /** The newest file of each required kind. */
            'documents' => VendorApplicationDocumentResource::collection($application->documents
                ->filter(fn (VendorApplicationDocument $document): bool => in_array($document->type, $required, true))
                ->sortBy(fn (VendorApplicationDocument $document): int|false => array_search($document->type, $required, true))
                ->values()),
            /** @var list<DocumentType> Every kind of file this business must send. */
            'required_documents' => $required,
            'documents_ok' => $application->documentsOk(),

            /** Automatic checks: true = fine, false = look closer, null = a value is missing. Only tax_ids_unused blocks approve. */
            'checks' => $this->resource->checks,

            /** Newest first. The first line has the open change request or the reject reason. */
            'history' => VendorApplicationEventResource::collection($application->events),
            /** @var array{id: string, number: string}|null The vendor that approve created. */
            'vendor' => $application->vendor === null ? null : [
                'id' => $application->vendor->id,
                'number' => $application->vendor->displayNumber(),
            ],
            /** @var array{id: string, number: string}|null The rejected application this one follows. */
            'previous_application' => $previous === null ? null : [
                'id' => $previous->id,
                'number' => (string) $previous->displayNumber(),
            ],
            'created_at' => $application->created_at->toIso8601String(),
            'updated_at' => $application->updated_at->toIso8601String(),
        ];
    }
}
