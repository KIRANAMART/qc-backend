<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Commission;

use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;

final class SaveRateRequest extends AllCitiesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Up to 2 decimals, 0 to 50.
            'percent' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:50'],
            // The one you loaded. 0: the vendor has no own rate yet.
            'version' => ['required', 'integer', 'min:0'],
            // For staff, in the change history. The vendor never sees it.
            'note' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['percent.*' => 'Enter 0 to 50, up to 2 decimals.'];
    }

    public function bps(): int
    {
        return (int) round((float) $this->validated('percent') * 100);
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    public function note(): ?string
    {
        return $this->text('note');
    }
}
