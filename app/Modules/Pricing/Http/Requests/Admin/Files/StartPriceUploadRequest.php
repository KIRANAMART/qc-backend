<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Files;

use App\Modules\Pricing\Http\Requests\PricingRequest;
use Illuminate\Support\Str;

final class StartPriceUploadRequest extends PricingRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('file_name');
        if (is_string($name)) {
            $this->merge(['file_name' => Str::squish((string) preg_replace('/[\x00-\x1F\x7F]/', ' ', basename(str_replace('\\', '/', $name))))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // A CSV file.
            'file_name' => ['bail', 'required', 'string', 'max:150', 'regex:/\.csv\z/i'],
            // Up to 10 MB (10485760 bytes).
            'size_bytes' => ['required', 'integer', 'min:1', 'max:'.(int) config('pricing.files.max_bytes')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file_name.max' => 'Give the file a shorter name.',
            'file_name.*' => 'Pick a CSV file. In Excel use "Save as" and then "CSV UTF-8 (Comma delimited)".',
            'size_bytes.max' => 'The file is larger than 10 MB.',
            'size_bytes.*' => 'This file is empty.',
        ];
    }
}
