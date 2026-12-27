<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Media\PictureLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class StartRequestPhotoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('file_name');
        if (is_string($name)) {
            // Some browsers send a path. Control characters have no place in a name.
            $this->merge(['file_name' => Str::squish((string) preg_replace('/[\x00-\x1F\x7F]/', ' ', basename(str_replace('\\', '/', $name))))]);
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
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file_name.*' => 'Give the file a shorter name.',
            'content_type.*' => 'Not a photo we can use. Use JPG, PNG or WebP.',
            'size_bytes.max' => 'The file is larger than 10 MB.',
            'size_bytes.*' => 'This file is empty.',
        ];
    }
}
