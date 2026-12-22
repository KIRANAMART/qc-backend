<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Timings;

use App\Support\OpeningHours\DayMode;
use App\Support\OpeningHours\WeeklyHours;
use App\Support\OpeningHours\WeeklyHoursInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveOpeningHoursRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // All seven days.
            'days' => ['required', 'array', 'list', 'size:7'],
            // 1 = Monday to 7 = Sunday.
            'days.*.weekday' => ['required', 'integer', 'between:1,7', 'distinct'],
            // hours: opens_at to closes_at. all_day: 24 hours. closed: no orders that day.
            'days.*.mode' => ['required', Rule::enum(DayMode::class)],
            // Indian time, steps of 15 minutes. Required for mode hours.
            'days.*.opens_at' => ['nullable', 'required_if:days.*.mode,hours', 'string', WeeklyHoursInput::QUARTER_HOUR],
            // Later than opens_at. 00:00 = midnight at the end of that day. Required for mode hours.
            'days.*.closes_at' => ['nullable', 'required_if:days.*.mode,hours', 'string', WeeklyHoursInput::QUARTER_HOUR],
            // The version you loaded, null for the first hours. 409 TIMINGS_VERSION_CONFLICT when they changed since.
            'version' => ['present', 'nullable', 'integer', 'min:1'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => WeeklyHoursInput::check($validator, 'days', $this->input('days'))];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return WeeklyHoursInput::messages('days');
    }

    public function week(): WeeklyHours
    {
        return WeeklyHoursInput::toWeek($this->validated('days'));
    }

    public function version(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }
}
