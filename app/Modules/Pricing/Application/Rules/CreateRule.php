<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Application\Prices\UpdatePrices;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceRule;

/** POST /admin/v1/pricing/rules */
final class CreateRule
{
    public function __construct(
        private readonly PriceTransaction $transaction,
        private readonly FillRule $fill,
        private readonly RulePlace $place,
        private readonly UpdatePrices $update,
        private readonly RuleAudit $audit,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function __invoke(RuleData $data): PriceRule
    {
        return $this->transaction->run(function () use ($data): PriceRule {
            $by = ['id' => $this->staff->id(), 'name' => $this->staff->name()];
            $rule = ($this->fill)(new PriceRule, $data);
            $rule->fill(['created_by_id' => $by['id'], 'created_by_name' => $by['name'], 'updated_by_id' => $by['id'], 'updated_by_name' => $by['name']])->save();
            $this->audit->record('rule.created', $rule, [], RuleAudit::snapshot($rule));
            if ($rule->active) {
                ($this->update)($this->place->stores($rule), $this->place->packSizeIds($rule), "New rule {$rule->name}", new Author(PriceSource::Rule, $by['id'], $by['name']), $rule->id);
            }

            return $rule->refresh();
        });
    }
}
