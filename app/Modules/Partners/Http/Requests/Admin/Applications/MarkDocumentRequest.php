<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Applications;

use App\Modules\Partners\Domain\Enums\DocumentMark;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class MarkDocumentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['mark' => ['required', Rule::enum(DocumentMark::class)]];
    }

    public function mark(): DocumentMark
    {
        return DocumentMark::from((string) $this->validated('mark'));
    }
}
