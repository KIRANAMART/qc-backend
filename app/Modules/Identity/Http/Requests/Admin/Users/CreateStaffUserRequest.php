<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

use App\Modules\Identity\Application\Access\AccessScope;
use Illuminate\Validation\Validator;

/**
 * Profile fields + optional roles and scope (the IAM-W2 form sends them together).
 * Without a scope the new user gets the creator's scope, never wider.
 */
final class CreateStaffUserRequest extends StaffUserRequest
{
    protected function ignoreId(): ?string
    {
        return null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), ...AccessRules::rules('sometimes')];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), ...AccessRules::messages()];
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
        return array_values((array) ($this->validated('role_ids') ?? []));
    }

    public function accessScope(): ?AccessScope
    {
        $scope = $this->validated('scope');

        return is_array($scope) ? AccessRules::scope($scope) : null;
    }
}
