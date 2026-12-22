<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Vendors;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** The internal note that suspend and reactivate share. */
abstract class VendorNoteRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('note'))) {
            $note = Str::squish($this->input('note'));
            $this->merge(['note' => $note === '' ? null : $note]);
        }
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }
}
