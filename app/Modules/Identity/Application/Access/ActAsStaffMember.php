<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Contracts\ActsAsStaff;
use App\Modules\Identity\Contracts\StaffMayNotAct;
use App\Modules\Identity\Domain\Models\StaffUser;
use Closure;
use Illuminate\Auth\RequestGuard;
use Illuminate\Contracts\Auth\Factory;

final class ActAsStaffMember implements ActsAsStaff
{
    public function __construct(
        private readonly Factory $auth,
        private readonly ResolvesStaffAccess $access,
    ) {}

    public function run(string $staffId, array $permissions, Closure $work): mixed
    {
        $user = StaffUser::query()->find($staffId);
        $access = $user === null || ! $user->isActive() ? null : $this->access->for($user);
        if ($user === null || $access === null || ! array_all($permissions, $access->can(...))) {
            throw new StaffMayNotAct;
        }

        /** @var RequestGuard $guard */
        $guard = $this->auth->guard('staff');
        $before = $guard->hasUser() ? $guard->user() : null;
        $guard->setUser($user);
        try {
            return $work();
        } finally {
            // A worker runs many jobs, so nobody may stay signed in.
            $before === null ? $guard->forgetUser() : $guard->setUser($before);
        }
    }
}
