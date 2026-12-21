<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

use App\Modules\Identity\Application\Access\AccessScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Roles (replace the whole list; empty = no access) and data scope of a staff user. */
final class UpdateStaffAccessRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = AccessRules::rules('present');
        $rules['scope'] = ['required', 'array'];

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return AccessRules::messages();
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [StoresNeedOneCity::check(...)];
    }

    /** @return list<string> */
    public function roleIds(): array
    {
        /** @var list<string> */
        return array_values((array) $this->validated('role_ids'));
    }

    public function accessScope(): AccessScope
    {
        /** @var array<string, mixed> $scope */
        $scope = $this->validated('scope');

        return AccessRules::scope($scope);
    }
}
