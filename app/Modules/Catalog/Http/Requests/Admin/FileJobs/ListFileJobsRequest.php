<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\FileJobs;

use App\Modules\Catalog\Domain\Enums\FileJobKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListFileJobsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: both.
            'kind' => ['sometimes', 'nullable', Rule::enum(FileJobKind::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
