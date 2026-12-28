<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Contracts\Auth\Factory;

/** The staff member behind the bearer token of the current request. */
final class SignedInStaffMember implements CurrentStaffMember
{
    public function __construct(
        private readonly Factory $auth,
        private readonly ResolvesStaffAccess $access,
    ) {}

    public function id(): ?string
    {
        return $this->user()?->id;
    }

    public function name(): ?string
    {
        return $this->user()?->name;
    }

    public function can(string $permission): bool
    {
        $user = $this->user();

        return $user !== null && $this->access->for($user)->can($permission);
    }

    public function isSuperAdmin(): bool
    {
        $user = $this->user();

        return $user !== null && $this->access->for($user)->hasRole(Role::SUPER_ADMIN);
    }

    private function user(): ?StaffUser
    {
        $user = $this->auth->guard('staff')->user();

        return $user instanceof StaffUser ? $user : null;
    }
}
