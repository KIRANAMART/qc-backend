<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Roles;

use App\Modules\Identity\Application\Access\PermissionCatalog;
use App\Modules\Identity\Application\Roles\RoleData;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and edit share one form (role editor, IAM-W3): name, description, scope level, matrix.
 * Name is unique (case-insensitive); permissions are codes from GET /access/permissions.
 */
abstract class RoleRequest extends FormRequest
{
    abstract protected function ignoreId(): ?string;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80', function (string $attribute, mixed $value, \Closure $fail): void {
                $taken = Role::query()
                    ->whereRaw('lower(name) = ?', [mb_strtolower(trim((string) $value))])
                    ->when($this->ignoreId() !== null, fn ($q) => $q->whereKeyNot($this->ignoreId()))
                    ->exists();
                if ($taken) {
                    $fail('A role with this name already exists.');
                }
            }],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            // The widest scope a holder of this role may get.
            'scope_level' => ['required', Rule::enum(ScopeLevel::class)],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(PermissionCatalog::codes())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['permissions.*.in' => 'Unknown permission.'];
    }

    public function roleData(): RoleData
    {
        $description = $this->validated('description');

        /** @var list<string> $permissions */
        $permissions = array_values((array) $this->validated('permissions'));

        return new RoleData(
            name: trim((string) $this->validated('name')),
            description: is_string($description) && trim($description) !== '' ? trim($description) : null,
            scopeLevel: ScopeLevel::from((string) $this->validated('scope_level')),
            permissions: $permissions,
        );
    }
}
