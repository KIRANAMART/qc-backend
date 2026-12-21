<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

use Illuminate\Foundation\Http\FormRequest;

final class DeactivateStaffUserRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // Shown in the audit log, e.g. "Left the company".
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
