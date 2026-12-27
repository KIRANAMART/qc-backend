<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Application\Prices\LoadStorePrices;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\PriceFileRowStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Modules\Pricing\Domain\Models\PriceFileRow;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\PriceMath;
use App\Modules\Pricing\Domain\RuleBook;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** Compares every line with the stores, the catalog and the prices of now. Changes no price. */
final class CheckPriceLines
{
    private const CHUNK = 500;

    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly LoadStorePrices $prices,
        private readonly PlanFilePrice $plan,
    ) {}

    /**
     * Inside a transaction. Replaces the rows of an earlier check.
     *
     * @param  array<int, array<string, string>>  $lines
     */
    public function __invoke(PriceFile $file, array $lines): void
    {
        [$targets, $problems] = $this->targets($lines);
        if (count($targets) > (int) config('pricing.files.max_prices')) {
            throw PriceFileException::badFile('This file changes more than '.number_format((int) config('pricing.files.max_prices')).' prices. Split it into smaller files.');
        }

        $file->lines()->delete();
        $rows = array_map(fn (CellProblem $problem, int $line): array => $this->row($file, $line, $lines[$line], ['problem' => $problem]), $problems, array_keys($problems));
        $rules = new RuleBook(PriceRule::query()->where('active', true)->get());
        foreach (array_chunk($targets, self::CHUNK) as $some) {
            $packSizes = $this->packSizes->byIds(array_values(array_unique(array_column($some, 'pack_size_id'))));
            $saved = ($this->prices)(array_values(array_unique(array_map(fn (array $target): string => $target['store']->id, $some))), array_map(strval(...), array_keys($packSizes)));
            foreach ($some as $target) {
                $rows[] = $this->target($file, $target, $packSizes, $saved, $rules);
            }
        }
        foreach (array_chunk($rows, self::CHUNK) as $some) {
            PriceFileRow::query()->insert($some);
        }
    }

    /**
     * Which stores and pack sizes the lines are about. A line for one store goes before a line for its whole city.
     *
     * @param  array<int, array<string, string>>  $lines
     * @return array{0: list<array{line: int, cells: array<string, string>, store: DarkStoreSummary, pack_size_id: string}>, 1: array<int, CellProblem>}
     */
    private function targets(array $lines): array
    {
        $byCode = $byCity = $places = $problems = $targets = [];
        foreach ($this->stores->all() as $store) {
            $byCode[$store->code] = $store;
            $byCity[$store->cityCode][] = $store;
        }
        $skus = [];
        foreach (array_chunk(array_values(array_unique(array_map(fn (array $cells): string => self::code($cells['sku']), $lines))), 1000) as $some) {
            $skus += $this->packSizes->idsBySku($some);
        }
        foreach ($lines as $line => $cells) {
            [$place, $sku] = [self::code($cells['store_code']), self::code($cells['sku'])];
            $places["{$place} {$sku}"][] = $line;
            if (! isset($byCode[$place]) && ! isset($byCity[$place])) {
                $problems[$line] = new CellProblem('store_code', $place === '' ? 'Fill in the code of a store or city' : 'No store or city of yours has this code');
            } elseif (! isset($skus[$sku])) {
                $problems[$line] = new CellProblem('sku', $sku === '' ? 'Fill in the SKU' : 'No pack size has this SKU');
            }
        }
        foreach ($lines as $line => $cells) {
            [$place, $sku] = [self::code($cells['store_code']), self::code($cells['sku'])];
            if (isset($problems[$line])) {
                continue;
            }
            $same = array_values(array_diff($places["{$place} {$sku}"], [$line]));
            if ($same !== []) {
                $problems[$line] = new CellProblem('sku', "Line {$same[0]} has the same store and SKU. Keep one of them");

                continue;
            }
            foreach (isset($byCode[$place]) ? [$byCode[$place]] : $byCity[$place] as $store) {
                if ($place === $store->code || ! isset($places["{$store->code} {$sku}"])) {
                    $targets[] = ['line' => $line, 'cells' => $cells, 'store' => $store, 'pack_size_id' => $skus[$sku]];
                }
            }
        }

        return [$targets, $problems];
    }

    /**
     * @param  array{line: int, cells: array<string, string>, store: DarkStoreSummary, pack_size_id: string}  $target
     * @param  array<string, PackSize>  $packSizes
     * @param  array<string, array<string, StorePrice>>  $saved
     * @return array<string, mixed>
     */
    private function target(PriceFile $file, array $target, array $packSizes, array $saved, RuleBook $rules): array
    {
        ['line' => $line, 'cells' => $cells, 'store' => $store, 'pack_size_id' => $id] = $target;
        $row = $saved[$store->id][$id] ?? null;
        // The error file then has one line for each store with a problem, ready to send again.
        $own = ['store_code' => $store->code] + $cells;
        $fields = ['store_id' => $store->id, 'pack_size_id' => $id, 'version' => $row === null ? 0 : $row->version, 'old_price_paise' => $row?->price_paise];
        try {
            $toRule = mb_strtolower($cells['selling_price']) === PriceFileColumns::TO_RULE;
            $price = $toRule ? null : ReadAmount::from('selling_price', $cells['selling_price']);
            $cost = ReadAmount::from('buying_cost', $cells['buying_cost'] ?? '');
            $write = ($this->plan)($store, $packSizes[$id], $row, $rules, $price, $toRule, $cost);
        } catch (CellProblem $problem) {
            return $this->row($file, $line, $own, [...$fields, 'problem' => $problem]);
        } catch (PricingException $e) {
            return $this->row($file, $line, $own, [...$fields, 'problem' => new CellProblem('selling_price', $e->getMessage())]);
        }

        $new = $write->decision->pricePaise;
        $changes = $new !== $row?->price_paise || $write->costPaise !== $row?->cost_paise || $write->decision->origin !== $row?->origin;

        return $this->row($file, $line, $own, [
            ...$fields,
            'status' => $changes ? PriceFileRowStatus::Checked : PriceFileRowStatus::Unchanged,
            'new_price_paise' => $new,
            'to_rule' => $toRule,
            'cost_paise' => $cost,
            'note' => trim(mb_substr($cells['note'] ?? '', 0, 200)) ?: null,
            'look_again' => match (true) {
                ! $changes || $new === null => null,
                PriceMath::isUnusual($row?->price_paise, $new) => 'unusual',
                $write->costPaise !== null && $new < $write->costPaise => 'below_cost',
                default => null,
            },
        ]);
    }

    /**
     * @param  array<string, string>  $cells
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function row(PriceFile $file, int $line, array $cells, array $fields): array
    {
        $problem = $fields['problem'] ?? null;

        return [
            'store_id' => null, 'pack_size_id' => null, 'version' => 0, 'old_price_paise' => null, 'new_price_paise' => null, 'to_rule' => false, 'cost_paise' => null, 'note' => null, 'look_again' => null,
            ...$fields,
            'price_file_id' => $file->id, 'line' => $line, 'cells' => json_encode($cells, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'status' => $problem instanceof CellProblem ? PriceFileRowStatus::LeftOut->value : $fields['status']->value,
            'problem_column' => $problem instanceof CellProblem ? $problem->column : null,
            'problem' => $problem instanceof CellProblem ? mb_substr($problem->getMessage(), 0, 300) : null,
        ];
    }

    private static function code(string $cell): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/', '', $cell));
    }
}
