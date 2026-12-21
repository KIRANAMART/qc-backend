<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Roles;

use App\Modules\Identity\Domain\Enums\ScopeLevel;

/** Fields an admin sets on a custom role. Permissions are <module>.<entry>.<action> codes. */
final readonly class RoleData
{
    /** @param  list<string>  $permissions */
    public function __construct(
        public string $name,
        public ?string $description,
        public ScopeLevel $scopeLevel,
        public array $permissions,
    ) {}
}
