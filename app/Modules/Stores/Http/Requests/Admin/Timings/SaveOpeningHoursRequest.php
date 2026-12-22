<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Timings;

use App\Modules\Stores\Domain\Enums\DayMode;
use App\Modules\Stores\Domain\OpeningHours\DayHours;
use App\Modules\Stores\Domain\OpeningHours\WeeklyHours;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveOpeningHoursRequest extends FormRequest
{
    private const QUARTER_HOUR = 'regex:/\A([01]\d|2[0-3]):(00|15|30|45)\z/';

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
            'days.*.opens_at' => ['nullable', 'required_if:days.*.mode,hours', 'string', self::QUARTER_HOUR],
            // Later than opens_at. 00:00 = midnight at the end of that day. Required for mode hours.
            'days.*.closes_at' => ['nullable', 'required_if:days.*.mode,hours', 'string', self::QUARTER_HOUR],
            // The version you loaded, null for the first hours. 409 TIMINGS_VERSION_CONFLICT when they changed since.
            'version' => ['present', 'nullable', 'integer', 'min:1'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var list<array{mode: string, opens_at?: string|null, closes_at?: string|null}> $days */
            $days = $this->input('days');

            foreach ($days as $i => $day) {
                if ($day['mode'] === DayMode::Hours->value) {
                    $hours = self::hours((string) ($day['opens_at'] ?? ''), (string) ($day['closes_at'] ?? ''));
                    if ($hours->closes <= $hours->opens) {
                        $validator->errors()->add("days.{$i}.closes_at", 'Closing time must be after opening time. For the whole night use 24 h.');
                    }
                }
            }

            if (array_all($days, fn (array $day): bool => $day['mode'] === DayMode::Closed->value)) {
                $validator->errors()->add('days', 'At least one day must be open.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'days.*.weekday.*' => 'Send every weekday once, 1 (Monday) to 7 (Sunday).',
            'days.*.mode.*' => 'Pick hours, 24 h or closed.',
            'days.*.opens_at.required_if' => 'Pick an opening time.',
            'days.*.opens_at.*' => 'Pick a time in steps of 15 minutes.',
            'days.*.closes_at.required_if' => 'Pick a closing time.',
            'days.*.closes_at.*' => 'Pick a time in steps of 15 minutes.',
            'days.*' => 'Send all seven days.',
        ];
    }

    public function week(): WeeklyHours
    {
        /** @var list<array{weekday: int|string, mode: string, opens_at?: string|null, closes_at?: string|null}> $days */
        $days = $this->validated('days');

        $week = [];
        foreach ($days as $day) {
            $week[(int) $day['weekday']] = match (DayMode::from($day['mode'])) {
                DayMode::Closed => null,
                DayMode::AllDay => DayHours::allDay(),
                DayMode::Hours => self::hours((string) ($day['opens_at'] ?? ''), (string) ($day['closes_at'] ?? '')),
            };
        }

        return new WeeklyHours($week);
    }

    public function version(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }

    private static function hours(string $opensAt, string $closesAt): DayHours
    {
        return new DayHours(DayHours::minutes($opensAt), DayHours::minutes($closesAt) ?: DayHours::DAY);
    }
}
