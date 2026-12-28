<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Catalog\Contracts\PackSizes\SupplyFacts;
use App\Modules\Inventory\Application\Batches\BatchDates;
use App\Modules\Inventory\Domain\Enums\SupplyGroup;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\GoodsReceiptLine;
use App\Modules\Inventory\Domain\SellUntil;
use Illuminate\Validation\ValidationException;

/** What may be taken in: not many more than ordered, with batch number and date where they are needed, and long enough to sell. */
final class CheckGoodsCount
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly FindsSupplyFacts $facts,
    ) {}

    /**
     * @return list<array{pieces: int, batch_number: string|null, expires_on: string|null, mrp_paise: int|null}> batches to save
     *
     * @throws ValidationException
     */
    public function __invoke(GoodsReceiptLine $line, GoodsCount $count): array
    {
        $kept = (int) $count->came - $count->refused;
        $wrong = match (true) {
            $kept < 0 => ['refused' => 'More pieces were refused than came.'],
            array_sum(array_column($count->batches, 'pieces')) !== $kept => ['batches' => "The batches have to add up to {$kept} pieces."],
            $kept > $line->orderLine->mayStillKeep() => ['came' => "Up to {$line->orderLine->mayStillKeep()} pieces can be kept. Refuse the others."],
            default => [],
        };
        if ($wrong !== []) {
            throw ValidationException::withMessages($wrong);
        }
        $packSize = $this->packSizes->byIds([$line->pack_size_id])[$line->pack_size_id] ?? null;
        $facts = $this->facts->of([$line->pack_size_id])[$line->pack_size_id] ?? new SupplyFacts(null, null, null, SupplyGroup::Other->value);
        $batches = $seen = [];
        foreach ($count->batches as $i => $batch) {
            // Loose goods have no date on them.
            if ($batch['expires_on'] === null && $packSize?->loose === true && $facts->shelfLifeDays !== null) {
                $batch['expires_on'] = IndianDay::in($facts->shelfLifeDays);
            }
            $batch['mrp_paise'] ??= $packSize?->mrpPaise;
            $wrong += $this->problem("batches.{$i}", $batch, $facts, $packSize);
            $key = json_encode([mb_strtolower((string) $batch['batch_number']), $batch['expires_on'], $batch['mrp_paise']]);
            if (isset($seen[$key])) {
                $wrong["batches.{$i}.pieces"] ??= 'This batch is here twice. Add the pieces up.';
            }
            $seen[$key] = true;
            $batches[] = $batch;
        }
        if ($wrong !== []) {
            throw ValidationException::withMessages($wrong);
        }

        return $batches;
    }

    /**
     * @param  array{pieces: int, batch_number: string|null, expires_on: string|null, mrp_paise: int|null}  $batch
     * @return array<string, string>
     */
    private function problem(string $field, array $batch, SupplyFacts $facts, ?PackSize $packSize): array
    {
        if ($batch['batch_number'] === null && $facts->group === SupplyGroup::Medicines->value) {
            return ["{$field}.batch_number" => 'Medicines need the batch number from the pack.'];
        }
        $date = $batch['expires_on'];
        if ($date === null) {
            return BatchDates::isNeeded($facts) ? ["{$field}.expires_on" => 'Type in the best before date.'] : [];
        }
        $sellUntil = SellUntil::of($date, $facts->shelfLifeDays);

        return match (true) {
            $date < IndianDay::today() => ["{$field}.expires_on" => 'This date is over. Refuse these pieces.'],
            $sellUntil < IndianDay::today() => ["{$field}.expires_on" => "Too close: the last day to sell was {$sellUntil}. Refuse these pieces."],
            $date > BatchDates::latest($facts) => ["{$field}.expires_on" => 'This date is too far away for '.($packSize->productName ?? 'this product').'. Check the year.'],
            default => [],
        };
    }
}
