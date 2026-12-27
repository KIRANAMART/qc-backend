<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests;

/** A list without filters of its own. */
final class PageRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // From meta.next_cursor, where the list has one.
            'cursor' => ['sometimes', 'nullable', 'string', 'max:500'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? 20);
    }
}
