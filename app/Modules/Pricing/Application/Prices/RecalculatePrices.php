<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\RuleBook;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** Works prices of our stores out again, after a change of the catalog, a rule or the stores. Safe to run twice. */
final class RecalculatePrices
{
    public function __construct(
        private readonly PriceTransaction $transaction,
        private readonly PlanStorePrices $plan,
        private readonly WriteStorePrices $write,
    ) {}

    /**
     * @param  array<string, DarkStoreSummary>  $stores
     * @param  list<string>  $packSizeIds
     * @param  Author|null  $by  null = the system
     * @return int how many prices changed
     */
    public function __invoke(array $stores, array $packSizeIds, ?Author $by = null): int
    {
        return $this->transaction->run(function () use ($stores, $packSizeIds, $by): int {
            $byMrp = $byRule = [];
            foreach (($this->plan)($stores, $packSizeIds, new RuleBook(PriceRule::query()->where('active', true)->get())) as $write) {
                if ($write->row !== null && $write->packSize->mrpPaise !== null && $write->row->mrp_paise !== null && $write->row->mrp_paise !== $write->packSize->mrpPaise) {
                    $byMrp[] = $write;
                } else {
                    $byRule[] = $write;
                }
            }

            return ($this->write)($byMrp, new Author(PriceSource::Mrp, $by?->id, $by?->name))
                + ($this->write)($byRule, new Author(PriceSource::Rule, $by?->id, $by?->name));
        });
    }
}
