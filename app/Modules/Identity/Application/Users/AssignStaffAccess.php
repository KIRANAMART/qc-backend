<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Application\Roles\GrantGuard;
use App\Modules\Identity\Application\Roles\RoleException;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/**
 * PUT /admin/v1/access/users/{id}/access (and the optional roles/scope of create): set a staff user's
 * roles and data scope. Rules (IAM-W3):
 *   - nobody changes their own access
 *   - you can only give roles whose permissions you hold, and a scope inside your own
 *   - the scope can't be wider than the widest role (a store manager role can't get platform scope)
 *   - the last active super admin keeps the role
 * Applies on the user's next request; no sign-out. Audited with from/to.
 */
final class AssignStaffAccess
{
    public function __construct(
        private readonly ResolvesStaffAccess $access,
        private readonly GrantGuard $guard,
        private readonly LastSuperAdminGuard $lastSuperAdmin,
        private readonly AuditTrail $audit,
    ) {}

    /** @param  list<string>  $roleIds */
    public function __invoke(StaffUser $actor, StaffUser $user, array $roleIds, AccessScope $scope, bool $isNewUser = false): StaffUser
    {
        if ($actor->is($user)) {
            throw RoleException::ownAccess();
        }

        $roles = Role::query()->whereKey($roleIds)->orderBy('code')->get();
        foreach ($roles as $role) {
            $this->guard->role($actor, $role);
        }

        if (! $this->access->for($actor)->scope()->covers($scope)) {
            throw RoleException::scopeNotHeld();
        }

        $widest = $roles->reduce(fn (?ScopeLevel $carry, Role $role): ScopeLevel => $carry === null || $role->scope_level->isWiderThan($carry) ? $role->scope_level : $carry);
        if ($widest !== null && $scope->level->isWiderThan($widest)) {
            throw RoleException::scopeWiderThanRoles();
        }

        return DB::transaction(function () use ($actor, $user, $roles, $scope, $isNewUser): StaffUser {
            $beforeRoles = $user->roles()->orderBy('code')->pluck('code')->all();
            $afterRoles = $roles->pluck('code')->all();
            $beforeScope = $user->accessScope()->toArray();

            if (in_array(Role::SUPER_ADMIN, $beforeRoles, true) && ! in_array(Role::SUPER_ADMIN, $afterRoles, true)) {
                $this->lastSuperAdmin->ensureNotLast($user);
            }

            $user->roles()->sync($roles->modelKeys());
            $user->forceFill([
                'scope_level' => $scope->level,
                'scope_city_ids' => $scope->cityIds,
                'scope_store_ids' => $scope->storeIds,
            ])->save();

            $changes = [];
            if ($beforeRoles !== $afterRoles) {
                $changes['roles'] = ['from' => $isNewUser ? null : $beforeRoles, 'to' => $afterRoles];
            }
            if ($isNewUser || $beforeScope !== $scope->toArray()) {
                $changes['scope'] = ['from' => $isNewUser ? null : $beforeScope, 'to' => $scope->toArray()];
            }
            if ($changes !== []) {
                $this->audit->record($actor, 'staff_user.access_changed', 'staff_user', $user->id, $changes);
            }

            return $user->load('roles');
        });
    }
}
