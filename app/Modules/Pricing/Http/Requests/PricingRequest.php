<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Helpers for the ids, words and lists that the requests of this module share. */
abstract class PricingRequest extends FormRequest
{
    /** @return list<string> */
    protected function moneyRule(string $presence = 'required'): array
    {
        // Paise with GST, up to ₹10,00,000.
        return [$presence, 'integer', 'min:1', 'max:100000000'];
    }

    protected function id(string $field): ?string
    {
        $id = $this->validated($field);

        return is_string($id) && $id !== '' ? strtolower($id) : null;
    }

    /** @return list<string> */
    protected function ids(string $field): array
    {
        return array_values(array_unique(array_map(fn (mixed $id): string => strtolower((string) $id), (array) ($this->validated($field) ?? []))));
    }

    protected function text(string $field): ?string
    {
        $text = trim((string) $this->validated($field));

        return $text === '' ? null : $text;
    }
}
