<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Limits;

use App\Modules\Catalog\Contracts\Masters\NamesCatalogMasters;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Domain\Models\PriceLimit;
use Illuminate\Validation\ValidationException;

/** The largest discount vendors may give, for a category or by default. Prices they have already stay. */
final class SaveLimit
{
    public function __construct(
        private readonly PriceTransaction $transaction,
        private readonly NamesCatalogMasters $names,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function create(string $categoryId, int $percent): PriceLimit
    {
        return $this->transaction->run(function () use ($categoryId, $percent): PriceLimit {
            if (! isset($this->names->categories([$categoryId])[$categoryId])) {
                throw ValidationException::withMessages(['category_id' => 'This category is not there any more. Pick another one.']);
            }
            if (PriceLimit::query()->where('category_id', $categoryId)->exists()) {
                throw PricingException::limitExists();
            }
            $limit = PriceLimit::query()->create(['category_id' => $categoryId, 'max_discount_percent' => $percent, ...$this->by()])->refresh();
            $this->audit->record('pricing', 'limit.created', 'price_limit', $limit->id, after: ['category_id' => $categoryId, 'max_discount_percent' => $percent]);

            return $limit;
        });
    }

    public function update(PriceLimit $limit, int $percent, int $version): PriceLimit
    {
        return $this->transaction->run(function () use ($limit, $percent, $version): PriceLimit {
            $limit = PriceLimit::query()->findOrFail($limit->id);
            if ($limit->version !== $version) {
                throw PricingException::limitChangedByOthers($limit);
            }
            $before = $limit->max_discount_percent;
            if ($before !== $percent) {
                $limit->update(['max_discount_percent' => $percent, 'version' => $version + 1, ...$this->by()]);
                $this->audit->record('pricing', 'limit.updated', 'price_limit', $limit->id, ['max_discount_percent' => $before], ['max_discount_percent' => $percent]);
            }

            return $limit;
        });
    }

    public function delete(PriceLimit $limit): void
    {
        if ($limit->category_id === null) {
            throw PricingException::defaultLimit();
        }
        $this->transaction->run(function () use ($limit): void {
            $limit->delete();
            $this->audit->record('pricing', 'limit.deleted', 'price_limit', $limit->id, ['category_id' => $limit->category_id, 'max_discount_percent' => $limit->max_discount_percent]);
        });
    }

    /** @return array{updated_by_id: string|null, updated_by_name: string|null} */
    private function by(): array
    {
        return ['updated_by_id' => $this->staff->id(), 'updated_by_name' => $this->staff->name()];
    }
}
