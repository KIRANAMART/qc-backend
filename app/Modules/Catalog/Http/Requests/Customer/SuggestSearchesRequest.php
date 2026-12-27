<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

final class SuggestSearchesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // What is typed so far, at least 2 letters or digits.
            'q' => ['required', 'string', 'max:'.SearchTextRule::MAX, new SearchTextRule],
        ];
    }

    public function text(): string
    {
        return (string) $this->validated('q');
    }
}
