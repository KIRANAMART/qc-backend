<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

use App\Modules\Identity\Domain\Enums\StaffStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListStaffUsersRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the name, email or mobile number.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'nullable', Rule::enum(StaffStatus::class)],
            // Only users holding this role.
            'role_id' => ['sometimes', 'nullable', 'string', 'size:26'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
