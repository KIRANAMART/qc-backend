<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Timings;

use App\Modules\Stores\Application\Timings\ClosureData;
use App\Support\OpeningHours\ClosedDaysInput;
use App\Support\OpeningHours\OpeningCalendar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/** Shared rules of adding and changing a holiday closure. "Today" is the Indian day. */
abstract class ClosureRequest extends FormRequest
{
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
        $last = ClosedDaysInput::lastDay();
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

            $problem = ClosedDaysInput::lengthProblem($this->string('starts_on')->toString(), $this->string('ends_on')->toString());
            if ($problem !== null) {
                $validator->errors()->add('ends_on', $problem);
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ClosedDaysInput::messages();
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
