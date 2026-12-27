<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Customer;

use App\Modules\Catalog\Application\Search\SearchText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** At least two letters or digits; spaces and signs do not count. */
final class SearchTextRule implements ValidationRule
{
    public const MAX = 80;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || mb_strlen(str_replace(' ', '', SearchText::plain($value))) < 2) {
            $fail('Type at least 2 letters.');
        }
    }
}
