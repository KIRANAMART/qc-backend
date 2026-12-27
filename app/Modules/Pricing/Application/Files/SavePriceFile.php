<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Pricing\Application\Prices\LoadStorePrices;
use App\Modules\Pricing\Application\Prices\WriteStorePrices;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\PriceFileRowStatus;
use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Modules\Pricing\Domain\Models\PriceFileRow;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\RuleBook;
use Illuminate\Support\Collection;

/**
 * Saves the checked lines, some at a time: the prices, their history and events, and the lines themselves in one
 * transaction. So a run that dies half way goes on where it was, and no price is changed twice.
 */
final class SavePriceFile
{
    private const CHUNK = 200;

    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly LoadStorePrices $prices,
        private readonly PlanFilePrice $plan,
        private readonly WriteStorePrices $write,
        private readonly PriceTransaction $transaction,
        private readonly CountPriceFile $count,
        private readonly WritePriceErrors $errors,
        private readonly MovePriceFile $move,
        private readonly PriceFileAudit $audit,
        private readonly TellPriceFileOwner $tell,
    ) {}

    /** @return bool is it finished? */
    public function __invoke(PriceFile $file): bool
    {
        $until = microtime(true) + (int) config('pricing.work_seconds');
        while (($left = $this->part($file)) === true) {
            if (microtime(true) >= $until) {
                return false;
            }
        }
        if ($left === null) {
            // Somebody pressed Stop.
            return true;
        }
        $hasErrorFile = ($this->errors)($file);
        $done = ($this->move)($file, [PriceFileStatus::Running], PriceFileStatus::Done, ['finished_at' => now(), 'has_error_file' => $hasErrorFile, 'counts' => ($this->count)($file)]);
        if ($done !== null) {
            $this->audit->record('finished', $done);
            $this->tell->about($done);
        }

        return true;
    }

    /** @return bool|null is there more? null = stopped */
    private function part(PriceFile $file): ?bool
    {
        return $this->transaction->run(function () use ($file): ?bool {
            $running = PriceFile::query()->whereKey($file->id)->where('status', PriceFileStatus::Running)->toBase()->update(['worked_at' => now()]);
            if ($running === 0) {
                return null;
            }
            $lines = $file->lines()->where('status', PriceFileRowStatus::Checked)->orderBy('line')->orderBy('id')->limit(self::CHUNK)->get();
            if ($lines->isEmpty()) {
                return false;
            }
            $this->save($file, $lines);

            return true;
        });
    }

    /** @param  Collection<int, PriceFileRow>  $lines */
    private function save(PriceFile $file, Collection $lines): void
    {
        $stores = $this->stores->all();
        $packSizes = $this->packSizes->byIds(array_values($lines->map(fn (PriceFileRow $line): string => (string) $line->pack_size_id)->unique()->all()));
        $saved = ($this->prices)(array_values($lines->map(fn (PriceFileRow $line): string => (string) $line->store_id)->unique()->all()), array_map(strval(...), array_keys($packSizes)));
        $rules = new RuleBook(PriceRule::query()->where('active', true)->get());
        $byNote = $done = [];
        foreach ($lines as $line) {
            $store = $stores[(string) $line->store_id] ?? null;
            $packSize = $packSizes[(string) $line->pack_size_id] ?? null;
            $row = $saved[(string) $line->store_id][(string) $line->pack_size_id] ?? null;
            try {
                if ($store === null || $packSize === null) {
                    throw new CellProblem('store_code', 'This store or product is not yours any more');
                }
                if (($row->version ?? 0) !== $line->version) {
                    // Staff decided on what the check showed.
                    throw new CellProblem('selling_price', ($row->updated_by_name ?? 'A rule').' changed this price after the check');
                }
                $price = $line->to_rule ? null : ReadAmount::from('selling_price', $line->cells['selling_price']);
                $byNote[$line->note ?? ''][] = ($this->plan)($store, $packSize, $row, $rules, $price, $line->to_rule, $line->cost_paise);
                $done[] = $line->id;
            } catch (CellProblem|PricingException $e) {
                $line->update(['status' => PriceFileRowStatus::LeftOut, 'problem_column' => $e instanceof CellProblem ? $e->column : 'selling_price', 'problem' => mb_substr($e->getMessage(), 0, 300)]);
            }
        }
        foreach ($byNote as $note => $writes) {
            ($this->write)($writes, new Author(PriceSource::File, $file->created_by_id, $file->created_by_name, $note === '' ? null : (string) $note, $file->id));
        }
        PriceFileRow::query()->whereKey($done)->toBase()->update(['status' => PriceFileRowStatus::Saved->value]);
    }
}
