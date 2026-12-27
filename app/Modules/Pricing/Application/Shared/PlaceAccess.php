<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Shared;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Pricing\Domain\Enums\RuleScope;

/** Who may change a rule or setting: of all stores only staff with "All cities", of a city or store its own staff. */
final class PlaceAccess
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly StoresInScope $stores,
    ) {}

    public function mayChange(RuleScope $type, ?string $id): bool
    {
        return $this->scope->coversAllCities() || match ($type) {
            RuleScope::All => false,
            RuleScope::City => in_array($id, $this->scope->cityIds() ?? [], true),
            RuleScope::Store => isset($this->stores->all()[(string) $id]),
        };
    }
}
