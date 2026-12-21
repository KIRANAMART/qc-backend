<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Stores;

use App\Modules\Stores\Domain\Enums\StoreCloseReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class CloseStoreRequest extends FormRequest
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
        return [
            'reason' => ['required', Rule::enum(StoreCloseReason::class)],
            // Staff only. Required when the reason is other.
            'note' => ['nullable', 'required_if:reason,other', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.*' => 'Pick a reason.',
            'note.required_if' => 'Write a short note when the reason is Other.',
            'note.*' => 'Use up to 200 letters.',
        ];
    }

    public function reason(): StoreCloseReason
    {
        return StoreCloseReason::from((string) $this->validated('reason'));
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }
}
