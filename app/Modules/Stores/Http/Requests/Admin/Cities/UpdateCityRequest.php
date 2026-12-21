<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Cities;

use App\Modules\Stores\Domain\Enums\CityStatus;
use Illuminate\Validation\Rule;

final class UpdateCityRequest extends CityRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // live needs one store that is open and has a service area and timings.
            'status' => ['required', Rule::enum(CityStatus::class)],
            // The version you loaded; 409 CITY_VERSION_CONFLICT when someone changed the city since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function cityStatus(): CityStatus
    {
        return CityStatus::from((string) $this->validated('status'));
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
