<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

use App\Modules\Partners\Application\Documents\DocumentInspector;
use App\Modules\Partners\Domain\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class StartDocumentUploadRequest extends FormRequest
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
            'type' => ['required', Rule::enum(DocumentType::class)],
            // Shown to the vendor and to staff.
            'file_name' => ['required', 'string', 'max:191'],
            // The type of the file. The server looks inside the file again after the upload.
            'content_type' => ['required', Rule::in(array_keys(DocumentInspector::TYPES))],
            // Up to 5 MB (5242880 bytes).
            'size_bytes' => ['required', 'integer', 'min:1', 'max:'.DocumentInspector::MAX_BYTES],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.*' => 'Pick which document this is.',
            'file_name.*' => 'Give the file a shorter name.',
            'content_type.*' => 'Send a PDF, JPG or PNG.',
            'size_bytes.max' => 'The limit is 5 MB. Send a smaller scan or a photo.',
            'size_bytes.*' => 'This file is empty.',
        ];
    }

    public function documentType(): DocumentType
    {
        return DocumentType::from((string) $this->validated('type'));
    }
}
