<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Application\Prices\UpdatePrices;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceRule;

/** DELETE /admin/v1/pricing/rules/{price_rule}: its prices go to the next rule that fits, or stay as set by hand. */
final class DeleteRule
{
    public function __construct(
        private readonly PriceTransaction $transaction,
        private readonly RuleAccess $access,
        private readonly RulePlace $place,
        private readonly UpdatePrices $update,
        private readonly RuleAudit $audit,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function __invoke(PriceRule $rule): void
    {
        $this->transaction->run(function () use ($rule): void {
            $rule = PriceRule::query()->findOrFail($rule->id);
            $this->access->mustSee($rule);
            $this->access->mustChange($rule->scope_type, $rule->scope_id);
            [$stores, $ids] = [$this->place->stores($rule), $this->place->packSizeIds($rule)];
            $rule->delete();
            $this->audit->record('rule.deleted', $rule, RuleAudit::snapshot($rule), []);
            ($this->update)($stores, $ids, "Deleted rule {$rule->name}", new Author(PriceSource::Rule, $this->staff->id(), $this->staff->name()));
        });
    }
}
