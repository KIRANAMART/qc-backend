<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Models\StockFile;

final class CountStockFile
{
    /** @return array{change: int, up: int, down: int, first: int, sold_out: int, sell_again: int, levels: int, unchanged: int, left_out: int, look_again: int, out_after: int, saved: int} */
    public function __invoke(StockFile $file): array
    {
        $counts = (array) $file->lines()->toBase()->selectRaw(<<<'SQL'
            count(*) filter (where status = 'checked') as change,
            count(*) filter (where status in ('checked', 'saved') and new_on_hand > old_on_hand) as up,
            count(*) filter (where status in ('checked', 'saved') and new_on_hand < old_on_hand) as down,
            count(*) filter (where status in ('checked', 'saved') and old_on_hand is null and new_on_hand is not null) as first,
            count(*) filter (where status in ('checked', 'saved') and sold_out) as sold_out,
            count(*) filter (where status in ('checked', 'saved') and not sold_out) as sell_again,
            count(*) filter (where status in ('checked', 'saved') and changes_low_at) as levels,
            count(*) filter (where status = 'unchanged') as unchanged,
            count(*) filter (where status = 'left_out') as left_out,
            count(*) filter (where status = 'checked' and look_again is not null) as look_again,
            count(*) filter (where status in ('checked', 'saved') and to_sell = 0 and (new_on_hand is not null or sold_out is not null)) as out_after,
            count(*) filter (where status = 'saved') as saved
            SQL)->first();
        $of = fn (string $name): int => (int) ($counts[$name] ?? 0);

        return ['change' => $of('change'), 'up' => $of('up'), 'down' => $of('down'), 'first' => $of('first'), 'sold_out' => $of('sold_out'), 'sell_again' => $of('sell_again'),
            'levels' => $of('levels'), 'unchanged' => $of('unchanged'), 'left_out' => $of('left_out'), 'look_again' => $of('look_again'), 'out_after' => $of('out_after'), 'saved' => $of('saved')];
    }
}
