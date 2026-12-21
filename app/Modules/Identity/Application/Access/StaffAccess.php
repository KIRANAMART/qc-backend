<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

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
}
