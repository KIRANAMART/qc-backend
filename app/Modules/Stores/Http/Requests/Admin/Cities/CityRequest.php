<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Cities;

use App\Modules\Stores\Application\Cities\CityData;
use App\Modules\Stores\Domain\Enums\IndianState;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Shared rules of create and update (one form in the admin web, STR-W1). */
abstract class CityRequest extends FormRequest
{
    /** Business days are Indian days, the server clock is UTC. */
    private const TIMEZONE = 'Asia/Kolkata';

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => Str::squish($this->input('name'))]);
        }

        if (is_string($this->input('code'))) {
            $this->merge(['code' => mb_strtoupper(trim($this->input('code')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Letters, spaces, dots and hyphens. Unique inside its state, ignoring case.
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:/\A\p{L}[\p{L}\p{M} .\-]*\z/u'],
            'state' => ['required', Rule::enum(IndianState::class)],
            // Three letters, saved in capitals. Unique. Locked once the city has a store.
            'code' => ['required', 'string', 'regex:/\A[A-Z]{3}\z/'],
            // YYYY-MM-DD, today or later (Indian time). An unchanged date in the past is accepted.
            'expected_launch_on' => ['present', 'nullable', 'date_format:Y-m-d', ...$this->launchDateRules()],
            // Centre of the city on store maps, inside India.
            'latitude' => ['required', 'numeric', 'between:6,38'],
            'longitude' => ['required', 'numeric', 'between:68,98'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 60 letters.',
            'state.*' => 'Pick a state.',
            'code.*' => 'Use exactly 3 letters.',
            'expected_launch_on.*' => 'Pick today or a later date.',
            'latitude.*' => 'Enter a point inside India (latitude 6 to 38).',
            'longitude.*' => 'Enter a point inside India (longitude 68 to 98).',
        ];
    }

    public function cityData(): CityData
    {
        $launch = $this->validated('expected_launch_on');

        return new CityData(
            name: (string) $this->validated('name'),
            state: IndianState::from((string) $this->validated('state')),
            code: (string) $this->validated('code'),
            expectedLaunchOn: is_string($launch) ? $launch : null,
            // Six decimals (about 10 cm) is what the table keeps.
            latitude: round((float) $this->validated('latitude'), 6),
            longitude: round((float) $this->validated('longitude'), 6),
        );
    }

    /** @return list<string> */
    private function launchDateRules(): array
    {
        $city = $this->route('city');
        $saved = $city instanceof City ? $city->expected_launch_on?->toDateString() : null;

        return $saved !== null && $this->input('expected_launch_on') === $saved
            ? []
            : ['after_or_equal:'.now(self::TIMEZONE)->toDateString()];
    }
}
