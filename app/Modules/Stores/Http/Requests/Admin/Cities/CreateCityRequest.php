<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Cities;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Stores\Domain\Enums\CityStatus;
use Illuminate\Validation\Rule;

final class CreateCityRequest extends CityRequest
{
    /** A city head has stores.cities.create through the role, but only "All cities" staff may add a city. */
    public function authorize(CurrentStaffScope $scope): bool
    {
        return $scope->coversAllCities();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Optional: a new city always starts as coming_soon.
            'status' => ['sometimes', Rule::in([CityStatus::ComingSoon->value])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), 'status.*' => 'A new city starts as Coming soon.'];
    }

    protected function failedAuthorization(): never
    {
        throw new ProblemException(403, 'FORBIDDEN', 'Only staff with access to all cities can add a city.');
    }
}
