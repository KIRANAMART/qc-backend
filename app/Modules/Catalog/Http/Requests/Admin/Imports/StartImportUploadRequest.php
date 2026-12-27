<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Imports;

use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class StartImportUploadRequest extends CatalogChangeRequest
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
            // A CSV file.
            'file_name' => ['bail', 'required', 'string', 'max:150', 'regex:/\.csv\z/i'],
            // Up to 10 MB (10485760 bytes).
            'size_bytes' => ['required', 'integer', 'min:1', 'max:'.(int) config('catalog.files.max_import_bytes')],
            // add_new: lines of products that are in the catalog are left out.
            'mode' => ['required', Rule::in(['add_new', 'add_and_change'])],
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
            'mode.*' => 'Pick if the file may change products.',
        ];
    }

    /** @return 'add_new'|'add_and_change' */
    public function mode(): string
    {
        return $this->validated('mode') === 'add_new' ? 'add_new' : 'add_and_change';
    }
}
