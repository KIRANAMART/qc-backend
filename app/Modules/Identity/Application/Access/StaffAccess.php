<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Domain\Enums\ScopeLevel;

/**
 * What a staff member may do: role codes, permission codes and data scope.
 * scope.level is platform (all cities), city or stores.
 */
final readonly class StaffAccess
{
    /**
     * @param  list<string>  $roles
     * @param  list<string>  $permissions
     * @param  list<string>  $cityIds
     * @param  list<string>  $storeIds
     */
    public function __construct(
        public array $roles = [],
        public array $permissions = [],
        public string $scopeLevel = 'platform',
        public array $cityIds = [],
        public array $storeIds = [],
    ) {}

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    public function hasRole(string $code): bool
    {
        return in_array($code, $this->roles, true);
    }

    public function scope(): AccessScope
    {
        return new AccessScope(ScopeLevel::from($this->scopeLevel), $this->cityIds, $this->storeIds);
    }
}
