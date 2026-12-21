<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/**
 * Roles + permissions + scope of a staff member, read from the database on every call (two small
 * indexed queries), so a role or scope change applies on the next request without signing out.
 */
final class RoleAccessResolver implements ResolvesStaffAccess
{
    public function for(StaffUser $user): StaffAccess
    {
        /** @var list<string> $roles */
        $roles = DB::table('identity.staff_user_roles')
            ->join('identity.roles', 'roles.id', '=', 'staff_user_roles.role_id')
            ->where('staff_user_id', $user->id)
            ->orderBy('roles.code')
            ->pluck('roles.code')
            ->all();

        /** @var list<string> $codes */
        $codes = DB::table('identity.staff_user_roles')
            ->join('identity.role_permissions', 'role_permissions.role_id', '=', 'staff_user_roles.role_id')
            ->where('staff_user_id', $user->id)
            ->distinct()
            ->pluck('permission_code')
            ->all();

        $codes = PermissionCatalog::withImpliedView($codes);
        $scope = $user->accessScope();

        return new StaffAccess(
            roles: $roles,
            permissions: $codes === [] ? [] : [...$codes, ...PermissionCatalog::entryCodes($codes), ...PermissionCatalog::ALWAYS],
            scopeLevel: $scope->level->value,
            cityIds: $scope->cityIds,
            storeIds: $scope->storeIds,
        );
    }
}
