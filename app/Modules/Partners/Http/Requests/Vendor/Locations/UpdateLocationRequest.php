<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Locations;

final class UpdateLocationRequest extends LocationRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // The version you loaded; 409 LOCATION_VERSION_CONFLICT when it changed since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
