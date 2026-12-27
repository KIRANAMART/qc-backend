<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Application\Prices\UpdatePrices;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceRule;

/** PATCH /admin/v1/pricing/rules/{price_rule}: also on and off. Prices the rule no longer gives go to the next rule, or stay as set by hand. */
final class UpdateRule
{
    public function __construct(
        private readonly PriceTransaction $transaction,
        private readonly RuleAccess $access,
        private readonly FillRule $fill,
        private readonly RulePlace $place,
        private readonly UpdatePrices $update,
        private readonly RuleAudit $audit,
        private readonly CurrentStaffMember $staff,
    ) {}

    /** @param  int  $version  the version the editor loaded */
    public function __invoke(PriceRule $rule, RuleData $data, int $version): PriceRule
    {
        return $this->transaction->run(function () use ($rule, $data, $version): PriceRule {
            $rule = PriceRule::query()->findOrFail($rule->id);
            $this->access->mustSee($rule);
            $this->access->mustChange($rule->scope_type, $rule->scope_id);
            if ($rule->version !== $version) {
                throw PricingException::ruleChangedByOthers($rule);
            }
            $old = clone $rule;
            $before = RuleAudit::snapshot($rule);
            ($this->fill)($rule, $data);
            $after = RuleAudit::snapshot($rule);
            if ($after === $before) {
                return $rule;
            }
            $author = new Author(PriceSource::Rule, $this->staff->id(), $this->staff->name());
            $rule->fill(['version' => $version + 1, 'updated_by_id' => $author->id, 'updated_by_name' => $author->name])->save();
            $this->audit->record('rule.updated', $rule, $before, $after);
            if (array_diff_key($after, ['name' => 1]) !== array_diff_key($before, ['name' => 1])) {
                ($this->update)($this->place->stores($old, $rule), $this->place->packSizeIds($old, $rule), "Changed rule {$rule->name}", $author, $rule->id);
            }

            return $rule;
        });
    }
}
