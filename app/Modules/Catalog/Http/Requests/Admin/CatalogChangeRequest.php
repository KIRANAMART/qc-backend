<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base of every request that changes the catalog, and the whole request where nothing is sent (delete). Every city
 * shares the catalog, so a city role can look at it but not change it.
 */
class CatalogChangeRequest extends FormRequest
{
    /** 2 or more letters or numbers; starts with one. Also & , . ' ’ ( ) + % / ! and hyphens, as in "Baby care 0-2". */
    protected const NAME = "/\\A(?=(?:.*[\\p{L}\\p{N}]){2})[\\p{L}\\p{N}][\\p{L}\\p{M}\\p{N} &,.'’()+%\\/!\\-]*\\z/u";

    public function authorize(CurrentStaffScope $scope): bool
    {
        return $scope->coversAllCities();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    protected function failedAuthorization(): never
    {
        throw new ProblemException(403, 'FORBIDDEN', 'Only staff with access to all cities can change the catalog.');
    }

    /** A rule for a field that is fixed after create: sending the saved value again is fine. */
    protected function unchanged(?string $saved, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($saved, $message): void {
            if ($value !== $saved) {
                $fail($message);
            }
        };
    }

    /** The field image_id. Older screens don't know it, so not sent means: keep the saved one. */
    protected function pickedImage(?string $saved): ?string
    {
        if (! $this->has('image_id')) {
            return $saved;
        }
        $id = $this->validated('image_id');

        return is_string($id) ? strtolower($id) : null;
    }

    /** Trims a text field and turns several spaces into one, before the rules run. */
    protected function squish(string ...$fields): void
    {
        foreach ($fields as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => str($this->input($field))->squish()->value()]);
            }
        }
    }
}
