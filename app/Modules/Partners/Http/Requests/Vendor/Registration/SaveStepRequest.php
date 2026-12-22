<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * One step of the registration form. Only types and lengths are checked here, so a half-typed step can be
 * saved; the rules of a complete step are in Application\Registration\ApplicationProblems.
 */
abstract class SaveStepRequest extends FormRequest
{
    /** Numbers people type with spaces or small letters. */
    protected const CAPITALS = [];

    /** Text with double spaces. */
    protected const TEXTS = [];

    /** @return array<string, mixed> */
    abstract protected function fieldRules(): array;

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach (static::CAPITALS as $field) {
            if (is_string($value = $this->input($field))) {
                $value = strtoupper((string) preg_replace('/\s+/', '', $value));
                $clean[$field] = $value === '' ? null : $value;
            }
        }
        foreach (static::TEXTS as $field) {
            if (is_string($value = $this->input($field))) {
                $value = Str::squish($value);
                $clean[$field] = $value === '' ? null : $value;
            }
        }

        $this->merge($clean);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->fieldRules(),
            // true = "Save and continue": the whole step must be right, else 400 and nothing is saved.
            // false = "Save and exit": keep what is typed.
            'complete' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, mixed> only the fields that were sent */
    public function values(): array
    {
        return array_diff_key($this->validated(), ['complete' => true]);
    }

    public function complete(): bool
    {
        return $this->boolean('complete');
    }
}
