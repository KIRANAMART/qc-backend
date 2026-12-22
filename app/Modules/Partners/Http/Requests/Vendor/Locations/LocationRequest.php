<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Locations;

use App\Modules\Partners\Application\Locations\LocationData;
use App\Support\Geo\GeoPoint;
use App\Support\OpeningHours\ClosedDays;
use App\Support\OpeningHours\ClosedDaysInput;
use App\Support\OpeningHours\DayMode;
use App\Support\OpeningHours\OpeningCalendar;
use App\Support\OpeningHours\WeeklyHoursInput;
use App\Support\Phone\IndianMobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Shared rules of adding and changing a location (one form in the vendor web, VND-W4). */
abstract class LocationRequest extends FormRequest
{
    private const TEXTS = ['name', 'building_street', 'area', 'pincode', 'landmark', 'contact_name'];

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach (self::TEXTS as $field) {
            if (is_string($this->input($field))) {
                $text = Str::squish($this->input($field));
                $clean[$field] = $text === '' ? null : $text;
            }
        }

        if (is_string($this->input('contact_phone'))) {
            $clean['contact_phone'] = IndianMobile::normalise($this->input('contact_phone')) ?? $this->input('contact_phone');
        }

        if (is_array($this->input('closures'))) {
            $clean['closures'] = array_map(fn (mixed $closure): mixed => is_array($closure) && is_string($closure['name'] ?? null)
                ? [...$closure, 'name' => Str::squish($closure['name'])] : $closure, $this->input('closures'));
        }

        $this->merge($clean);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $today = OpeningCalendar::today();
        $last = ClosedDaysInput::lastDay();

        return [
            // For your staff and riders; customers see the shop name. Unique within your locations, ignoring case.
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'building_street' => ['required', 'string', 'min:2', 'max:160'],
            'area' => ['required', 'string', 'min:2', 'max:60'],
            'pincode' => ['required', 'string', 'regex:/\A[1-9]\d{5}\z/'],
            'landmark' => ['present', 'nullable', 'string', 'max:80'],
            // The shop door, within 50 km of the city centre. Saved with 6 decimals.
            'latitude' => ['required', 'numeric', 'between:6,38'],
            'longitude' => ['required', 'numeric', 'between:68,98'],
            'contact_name' => ['required', 'string', 'min:2', 'max:120'],
            // 10-digit mobile number. Sent back as +91XXXXXXXXXX.
            'contact_phone' => ['required', 'string', 'regex:/\A\+91[6-9]\d{9}\z/'],

            // Kilometres around the pin, steps of 0.1. Null together with delivery_minutes: not set yet.
            'radius_km' => ['present', 'nullable', 'required_with:delivery_minutes', 'numeric', 'between:0.5,10', 'decimal:0,1'],
            // The promise to customers from order to door, steps of 5.
            'delivery_minutes' => ['present', 'nullable', 'required_with:radius_km', 'integer', 'between:15,120', 'multiple_of:5'],

            // All seven days, or null when they are not set yet.
            'hours' => ['present', 'nullable', 'array', 'list', 'size:7'],
            // 1 = Monday to 7 = Sunday.
            'hours.*.weekday' => ['required', 'integer', 'between:1,7', 'distinct'],
            // hours: opens_at to closes_at. all_day: 24 hours. closed: no orders that day.
            'hours.*.mode' => ['required', Rule::enum(DayMode::class)],
            // Indian time, steps of 15 minutes. Required for mode hours.
            'hours.*.opens_at' => ['nullable', 'required_if:hours.*.mode,hours', 'string', WeeklyHoursInput::QUARTER_HOUR],
            // Later than opens_at. 00:00 = midnight at the end of that day. Required for mode hours.
            'hours.*.closes_at' => ['nullable', 'required_if:hours.*.mode,hours', 'string', WeeklyHoursInput::QUARTER_HOUR],

            // All running and planned closed days: one that is missing here is removed. They can't overlap.
            'closures' => ['present', 'array', 'list', 'max:'.ClosedDaysInput::MAX_PLANNED],
            // Shown to customers: "Closed for Diwali".
            'closures.*.name' => ['required', 'string', 'min:2', 'max:40'],
            // First day (Indian day), from today up to 365 days ahead. One that runs now keeps its first day.
            'closures.*.starts_on' => ['required', 'date_format:Y-m-d', "before_or_equal:{$last}"],
            // Last day, included. At most 30 days in total.
            'closures.*.ends_on' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}", "before_or_equal:{$last}"],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            fn (Validator $validator) => WeeklyHoursInput::check($validator, 'hours', $this->input('hours')),
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['closures', 'closures.*'])) {
                    return;
                }
                foreach ($this->closures() as $i => $closure) {
                    $problem = ClosedDaysInput::lengthProblem($closure->from, $closure->to);
                    if ($problem !== null) {
                        $validator->errors()->add("closures.{$i}.ends_on", $problem);
                    }
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 60 letters.',
            'building_street.*' => 'Enter the building and street.',
            'area.*' => 'Enter the area.',
            'pincode.*' => 'Enter 6 digits.',
            'landmark.*' => 'Use up to 80 letters.',
            'latitude.*' => 'Put the pin on your shop, inside India.',
            'longitude.*' => 'Put the pin on your shop, inside India.',
            'contact_name.*' => 'Enter a name.',
            'contact_phone.*' => 'Enter a 10 digit mobile number.',
            'radius_km.*' => 'Enter 0.5 to 10, in steps of 0.1.',
            'delivery_minutes.*' => 'Pick a delivery time.',
            ...WeeklyHoursInput::messages('hours'),
            'closures.max' => 'You can plan up to '.ClosedDaysInput::MAX_PLANNED.' closed periods.',
            ...ClosedDaysInput::messages('closures.*.'),
        ];
    }

    public function location(): LocationData
    {
        $radius = $this->validated('radius_km');
        $minutes = $this->validated('delivery_minutes');
        $landmark = $this->validated('landmark');
        /** @var list<array{weekday: int|string, mode: string, opens_at?: string|null, closes_at?: string|null}>|null $hours */
        $hours = $this->validated('hours');

        return new LocationData(
            name: (string) $this->validated('name'),
            buildingStreet: (string) $this->validated('building_street'),
            area: (string) $this->validated('area'),
            pincode: (string) $this->validated('pincode'),
            landmark: is_string($landmark) ? $landmark : null,
            location: new GeoPoint((float) $this->validated('latitude'), (float) $this->validated('longitude')),
            contactName: (string) $this->validated('contact_name'),
            contactPhone: (string) $this->validated('contact_phone'),
            radiusKm: $radius === null ? null : (float) $radius,
            deliveryMinutes: $minutes === null ? null : (int) $minutes,
            hours: $hours === null ? null : WeeklyHoursInput::toWeek($hours),
            closures: $this->closures(),
        );
    }

    /** @return list<ClosedDays> */
    private function closures(): array
    {
        /** @var list<array{name: string, starts_on: string, ends_on: string}> $closures */
        $closures = $this->input('closures', []);

        return array_map(fn (array $closure): ClosedDays => new ClosedDays($closure['name'], $closure['starts_on'], $closure['ends_on']), $closures);
    }
}
