<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Vendors;

use App\Modules\Partners\Domain\Enums\SuspendReason;
use Illuminate\Validation\Rule;

final class SuspendVendorRequest extends VendorNoteRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The vendor sees it in the SMS and email.
            'reason' => ['required', Rule::enum(SuspendReason::class)],
            // Staff only. Required when the reason is other.
            'note' => ['nullable', 'required_if:reason,other', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.*' => 'Pick a reason.',
            'note.required_if' => 'Write a note when the reason is Other.',
            'note.*' => 'Use up to 300 letters.',
        ];
    }

    public function reason(): SuspendReason
    {
        return SuspendReason::from((string) $this->validated('reason'));
    }
}
