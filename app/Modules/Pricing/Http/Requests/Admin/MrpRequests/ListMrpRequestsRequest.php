<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\MrpRequests;

use App\Modules\Pricing\Domain\Enums\MrpRequestStatus;
use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;
use Illuminate\Validation\Rule;

final class ListMrpRequestsRequest extends AllCitiesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: waiting.
            'status' => ['sometimes', Rule::enum(MrpRequestStatus::class)],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function status(): MrpRequestStatus
    {
        return MrpRequestStatus::from((string) ($this->validated('status') ?? 'waiting'));
    }
}
