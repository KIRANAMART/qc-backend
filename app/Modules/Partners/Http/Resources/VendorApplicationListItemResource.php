<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Applications\ApplicationRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of Partners > Onboarding and KYC.
 *
 * @property ApplicationRow $resource
 */
final class VendorApplicationListItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $application = $this->resource->application;

        return [
            'id' => $application->id,
            /** @var string "VA-000131" */
            'number' => (string) $application->displayNumber(),
            'shop_name' => $application->shop_name,
            'city' => [
                'id' => (string) $application->city_id,
                'name' => $this->resource->city?->name,
            ],
            'delivery_mode' => $application->delivery_mode,
            'documents' => [
                'ok' => $application->documentsOk(),
                'required' => count($application->requiredDocuments()),
            ],
            'status' => $application->status,
            /** @var int 2 or more with status submitted = "Resubmitted". */
            'submit_count' => $application->submit_count,
            /** The last time the vendor sent it. */
            'submitted_at' => $application->submitted_at?->toIso8601String(),
        ];
    }
}
