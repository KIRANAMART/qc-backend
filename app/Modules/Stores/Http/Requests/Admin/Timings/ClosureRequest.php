<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Timings;

use App\Modules\Stores\Application\Timings\ClosureData;
use App\Modules\Stores\Domain\OpeningHours\OpeningCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/** Shared rules of adding and changing a holiday closure. "Today" is the Indian day. */
abstract class ClosureRequest extends FormRequest
{
    public const MAX_DAYS_AHEAD = 365;

    public const MAX_DAYS_LONG = 30;

    /** Y-m-d first day of the closure that is edited: a running one may keep it. Null for a new closure. */
    abstract protected function savedStart(): ?string;

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => Str::squish($this->input('name'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $today = OpeningCalendar::today();
        $last = CarbonImmutable::parse($today)->addDays(self::MAX_DAYS_AHEAD)->toDateString();
        $startUnchanged = $this->savedStart() !== null && $this->input('starts_on') === $this->savedStart();

        return [
            // Shown to customers: "Closed for Diwali".
            'name' => ['required', 'string', 'min:2', 'max:40'],
            // First day (Indian day), from today up to 365 days ahead.
            'starts_on' => ['required', 'date_format:Y-m-d', "before_or_equal:{$last}", ...($startUnchanged ? [] : ["after_or_equal:{$today}"])],
            // Last day, included. At most 30 days in total.
            'ends_on' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}", "before_or_equal:{$last}"],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $days = 1 + (int) CarbonImmutable::parse($this->string('starts_on')->toString())
                ->diffInDays(CarbonImmutable::parse($this->string('ends_on')->toString()));

            if ($days < 1) {
                $validator->errors()->add('ends_on', 'The last day must be the first day or later.');
            } elseif ($days > self::MAX_DAYS_LONG) {
                $validator->errors()->add('ends_on', 'A closure can be at most '.self::MAX_DAYS_LONG.' days long.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 40 letters.',
            'starts_on.*' => 'Pick a day from today up to '.self::MAX_DAYS_AHEAD.' days ahead.',
            'ends_on.*' => 'Pick a day from today up to '.self::MAX_DAYS_AHEAD.' days ahead.',
        ];
    }

    public function closureData(): ClosureData
    {
        return new ClosureData(
            name: (string) $this->validated('name'),
            startsOn: (string) $this->validated('starts_on'),
            endsOn: (string) $this->validated('ends_on'),
        );
    }
}
