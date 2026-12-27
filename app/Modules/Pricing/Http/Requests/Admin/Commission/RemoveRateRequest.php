<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Commission;

use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;

final class RemoveRateRequest extends AllCitiesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The one you loaded.
            'version' => ['required', 'integer', 'min:1'],
            // For staff, in the change history. The vendor never sees it.
            'note' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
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
