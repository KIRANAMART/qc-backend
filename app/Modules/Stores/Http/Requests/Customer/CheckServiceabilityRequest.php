<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

final class CheckServiceabilityRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Any place on earth: outside India is simply not served.
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'latitude.*' => 'Enter a latitude from -90 to 90.',
            'longitude.*' => 'Enter a longitude from -180 to 180.',
        ];
    }

    public function latitude(): float
    {
        return (float) $this->validated('latitude');
    }

    public function longitude(): float
    {
        return (float) $this->validated('longitude');
    }
}
