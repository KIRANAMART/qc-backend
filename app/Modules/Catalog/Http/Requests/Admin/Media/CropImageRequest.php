<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Media;

use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;

final class CropImageRequest extends CatalogChangeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // A square in pixels of the original after turning it. null = show the whole picture again.
            /** @var array{x: int, y: int, size: int, rotate: int}|null */
            'crop' => ['present', 'nullable', 'array:x,y,size,rotate'],
            'crop.x' => ['required_with:crop', 'integer', 'between:0,8000'],
            'crop.y' => ['required_with:crop', 'integer', 'between:0,8000'],
            'crop.size' => ['required_with:crop', 'integer', 'between:1,8000'],
            // Clockwise, before the square is cut out: 0, 90, 180 or 270.
            'crop.rotate' => ['required_with:crop', 'integer', 'between:0,270', 'multiple_of:90'],
            // The version you loaded; 409 IMAGE_VERSION_CONFLICT when someone changed the image since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['crop.*' => 'Pick a square inside the picture.', 'crop.*.*' => 'Pick a square inside the picture.'];
    }

    /** @return array{x: int, y: int, size: int, rotate: int}|null */
    public function crop(): ?array
    {
        $crop = $this->validated('crop');

        return is_array($crop) && $crop !== []
            ? ['x' => (int) $crop['x'], 'y' => (int) $crop['y'], 'size' => (int) $crop['size'], 'rotate' => (int) $crop['rotate']]
            : null;
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
