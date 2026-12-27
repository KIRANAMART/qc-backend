<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Media;

use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;

final class UpdateImageRequest extends CatalogChangeRequest
{
    protected function prepareForValidation(): void
    {
        $this->squish('alt_text');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // What the picture shows. An image on a product must have one.
            'alt_text' => ['present', 'nullable', 'string', 'max:125'],
            // The version you loaded; 409 IMAGE_VERSION_CONFLICT when someone changed the image since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['alt_text.*' => 'Enter up to 125 letters.'];
    }

    public function altText(): ?string
    {
        $text = $this->validated('alt_text');

        return is_string($text) && $text !== '' ? $text : null;
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
