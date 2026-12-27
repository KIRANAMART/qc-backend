<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Media;

use App\Modules\Catalog\Application\Media\PictureLimits;
use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class StartImageUploadRequest extends CatalogChangeRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('file_name');
        if (is_string($name)) {
            // Some browsers send a path. Control characters have no place in a name.
            $name = Str::squish((string) preg_replace('/[\x00-\x1F\x7F]/', ' ', basename(str_replace('\\', '/', $name))));
            $this->merge(['file_name' => $name]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file_name' => ['required', 'string', 'max:150'],
            // The server looks inside the file again after the upload.
            'content_type' => ['required', Rule::in(PictureLimits::TYPES)],
            // Up to 10 MB (10485760 bytes).
            'size_bytes' => ['required', 'integer', 'min:1', 'max:'.PictureLimits::MAX_BYTES],
            // Decides the smallest picture: product 800 x 800 px, category and brand 512 x 512.
            'used_for' => ['required', Rule::enum(ImagePurpose::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file_name.*' => 'Give the file a shorter name.',
            'content_type.*' => 'Not a picture we can use. Use JPG, PNG or WebP.',
            'size_bytes.max' => 'The file is larger than 10 MB.',
            'size_bytes.*' => 'This file is empty.',
            'used_for.*' => 'Say if it is for a product, category or brand.',
        ];
    }

    public function usedFor(): ImagePurpose
    {
        return ImagePurpose::from((string) $this->validated('used_for'));
    }
}
