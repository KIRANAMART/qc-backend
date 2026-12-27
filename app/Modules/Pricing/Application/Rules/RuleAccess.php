<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** A rule for one city or store belongs to its staff; a rule for all stores is seen by everybody and changed with "All cities". */
final class RuleAccess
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

    public function mustChange(RuleScope $type, ?string $id): void
    {
        if (! $this->mayChange($type, $id)) {
            throw new ProblemException(403, 'FORBIDDEN', 'You can only change rules of your own cities or stores.');
        }
    }

    /** 404 for a rule of a city the staff member does not work in. */
    public function mustSee(PriceRule $rule): void
    {
        if (! $this->visible()->whereKey($rule->id)->exists()) {
            throw new ModelNotFoundException;
        }
    }

    /** @return Builder<PriceRule> */
    public function visible(): Builder
    {
        $rules = PriceRule::query();
        if ($this->scope->coversAllCities()) {
            return $rules;
        }
        $stores = $this->stores->all();
        // A rule of the city also sets the prices of a store manager's store.
        $cities = [...$this->scope->cityIds() ?? [], ...array_map(fn (DarkStoreSummary $store): string => $store->cityId, $stores)];

        return $rules->where(fn (Builder $any) => $any
            ->where('scope_type', RuleScope::All)
            ->orWhere(fn (Builder $q) => $q->where('scope_type', RuleScope::City)->whereIn('scope_id', $cities))
            ->orWhere(fn (Builder $q) => $q->where('scope_type', RuleScope::Store)->whereIn('scope_id', array_keys($stores))));
    }
}
