<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\MrpRequests;

use App\Modules\Pricing\Domain\Enums\MrpRejectReason;
use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;
use Illuminate\Validation\Rule;

final class RejectMrpRequestRequest extends AllCitiesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(MrpRejectReason::class)],
            // The vendor reads it word for word. Required for other.
            'message' => ['nullable', 'string', 'max:300', 'required_if:reason,other'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['reason.*' => 'Pick a reason.', 'message.required_if' => 'Write a message to the vendor.'];
    }

    public function reason(): MrpRejectReason
    {
        return MrpRejectReason::from((string) $this->validated('reason'));
    }

    public function message(): ?string
    {
        return $this->text('message');
    }
}
