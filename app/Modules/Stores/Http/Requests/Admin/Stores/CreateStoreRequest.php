<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Stores;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

final class CreateStoreRequest extends StoreRequest
{
    /** Staff limited to single stores can't add one, whatever their role holds. */
    public function authorize(CurrentStaffScope $scope): bool
    {
        return $scope->cityIds() !== [];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Only a city inside your scope. Gives the store its code (BLR-07) and can't change later.
            'city_id' => ['required', 'string', $this->cityInScope()],
            ...parent::rules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), 'city_id.*' => 'Pick a city.'];
    }

    public function cityId(): string
    {
        return (string) $this->validated('city_id');
    }

    protected function failedAuthorization(): never
    {
        throw new ProblemException(403, 'FORBIDDEN', 'Only staff with access to a whole city can add a store.');
    }

    /** A city outside the scope gets the same answer as one that does not exist. */
    private function cityInScope(): Exists
    {
        $cityIds = app(CurrentStaffScope::class)->cityIds();
        $rule = Rule::exists(City::class, 'id');

        return $cityIds === null ? $rule : $rule->whereIn('id', $cityIds);
    }
}
