<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Contracts\Auth\Factory;

/** Scope of the staff member behind the bearer token of the current request. */
final class SignedInStaffScope implements CurrentStaffScope
{
    public function __construct(
        private readonly Factory $auth,
        private readonly ResolvesStaffAccess $access,
    ) {}

    public function coversAllCities(): bool
    {
        return $this->scope()?->level === ScopeLevel::Platform;
    }

    public function cityIds(): ?array
    {
        $scope = $this->scope();

        return match ($scope?->level) {
            ScopeLevel::Platform => null,
            ScopeLevel::City => $scope->cityIds,
            default => [],
        };
    }

    public function storeIds(): ?array
    {
        $scope = $this->scope();

        return $scope?->level === ScopeLevel::Stores ? $scope->storeIds : null;
    }

    private function scope(): ?AccessScope
    {
        $user = $this->auth->guard('staff')->user();

        return $user instanceof StaffUser ? $this->access->for($user)->scope() : null;
    }
}
