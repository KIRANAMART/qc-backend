<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Pricing\Application\Prices\PlanStorePrices;
use App\Modules\Pricing\Application\Prices\StorePriceWrite;
use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Enums\RuleMethod;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\RuleBook;
use Illuminate\Database\Eloquent\Builder;

/** Counts what a new, changed or deleted rule would do. The same code works the prices out as for the real change. */
final class PreviewRule
{
    private const CHUNK = 500;

    public function __construct(
        private readonly FillRule $fill,
        private readonly RuleAccess $access,
        private readonly RulePlace $place,
        private readonly PlanStorePrices $plan,
    ) {}

    /** @param  PriceRule|null  $saved  the rule that changes; null = a new one */
    public function change(?PriceRule $saved, RuleData $data): RulePreview
    {
        if ($saved !== null) {
            $this->access->mustSee($saved);
        }
        $new = $saved === null ? new PriceRule : clone $saved;
        ($this->fill)($new, $data);
        if ($saved === null) {
            $new->id = 'new';
        }

        return $this->count($saved, $new);
    }

    public function removal(PriceRule $rule): RulePreview
    {
        $this->access->mustSee($rule);

        return $this->count($rule, null);
    }

    private function count(?PriceRule $old, ?PriceRule $new): RulePreview
    {
        $places = array_values(array_filter([$old, $new]));
        $stores = $this->place->stores(...$places);
        $rules = PriceRule::query()->where('active', true)->when($old !== null, fn (Builder $query) => $query->whereKeyNot($old?->id))->get()->all();
        $book = new RuleBook($new === null ? $rules : [...$rules, $new]);
        $preview = new RulePreview;
        foreach (array_chunk($this->place->packSizeIds(...$places), self::CHUNK) as $ids) {
            foreach (($this->plan)($stores, $ids, $book) as $write) {
                $this->add($preview, $write, $old, $new);
            }
        }

        return $preview;
    }

    private function add(RulePreview $preview, StorePriceWrite $write, ?PriceRule $old, ?PriceRule $new): void
    {
        [$row, $decision] = [$write->row, $write->decision];
        $wasOld = $old !== null && $row?->rule_id === $old->id;
        $isNew = $new !== null && $decision->rule?->id === $new->id;
        if ($row?->origin === PriceOrigin::Hand) {
            $preview->byHand++;

            return;
        }
        if (! $wasOld && ! $isNew) {
            return;
        }
        $preview->prices++;
        if ($wasOld && ! $isNew) {
            if ($decision->rule !== null) {
                $preview->followedBy[$decision->rule->id] = $decision->rule->name;
            } elseif ($decision->origin === PriceOrigin::Hand) {
                $preview->withoutRule++;
            }
        }
        $price = (int) $decision->pricePaise;
        $preview->belowCost += $row?->cost_paise !== null && $price < $row->cost_paise ? 1 : 0;
        $preview->withoutCost += $isNew && $new->method === RuleMethod::Markup && $row?->cost_paise === null ? 1 : 0;
        if ($row?->price_paise === $price) {
            return;
        }
        match (true) {
            $row?->price_paise === null => $preview->first++,
            $price > $row->price_paise => $preview->up++,
            default => $preview->down++,
        };
        if (count($preview->examples) < 3) {
            $preview->examples[] = $write;
        }
    }
}
