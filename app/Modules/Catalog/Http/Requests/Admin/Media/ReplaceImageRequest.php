<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Media;

use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;

final class ReplaceImageRequest extends CatalogChangeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // An upload you started and sent, but did not complete.
            'upload_id' => ['required', 'ulid'],
            // The version you loaded; 409 IMAGE_VERSION_CONFLICT when someone changed the image since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function uploadId(): string
    {
        return strtolower((string) $this->validated('upload_id'));
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
