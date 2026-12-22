<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Applications;

use App\Modules\Partners\Domain\Enums\RejectReason;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class RejectApplicationRequest extends DecisionRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('note'))) {
            $note = Str::squish($this->input('note'));
            $this->merge(['note' => $note === '' ? null : $note]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $needsNote = array_filter(RejectReason::cases(), fn (RejectReason $reason): bool => $reason->needsNote());

        return [
            ...$this->submitCountRule(),
            // The vendor sees it.
            'reason' => ['required', Rule::enum(RejectReason::class)],
            // Staff only. Required for fake_document and other.
            'note' => ['nullable', 'required_if:reason,'.implode(',', array_column($needsNote, 'value')), 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.*' => 'Pick a reason.',
            'note.required_if' => 'Write an internal note for this reason.',
            'note.*' => 'Use up to 300 letters.',
        ];
    }

    public function reason(): RejectReason
    {
        return RejectReason::from((string) $this->validated('reason'));
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }
}
