<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Models\PriceFile;

final class CountPriceFile
{
    /** @return array{change: int, up: int, down: int, first: int, unchanged: int, left_out: int, left_out_lines: int, look_again: int, saved: int} */
    public function __invoke(PriceFile $file): array
    {
        $counts = (array) $file->lines()->toBase()->selectRaw(<<<'SQL'
            count(*) filter (where status = 'checked') as change,
            count(*) filter (where status in ('checked', 'saved') and new_price_paise > old_price_paise) as up,
            count(*) filter (where status in ('checked', 'saved') and new_price_paise < old_price_paise) as down,
            count(*) filter (where status in ('checked', 'saved') and old_price_paise is null and new_price_paise is not null) as first,
            count(*) filter (where status = 'unchanged') as unchanged,
            count(*) filter (where status = 'left_out') as left_out,
            count(distinct line) filter (where status = 'left_out') as left_out_lines,
            count(*) filter (where status = 'checked' and look_again is not null) as look_again,
            count(*) filter (where status = 'saved') as saved
            SQL)->first();
        $of = fn (string $name): int => (int) ($counts[$name] ?? 0);

        return ['change' => $of('change'), 'up' => $of('up'), 'down' => $of('down'), 'first' => $of('first'), 'unchanged' => $of('unchanged'),
            'left_out' => $of('left_out'), 'left_out_lines' => $of('left_out_lines'), 'look_again' => $of('look_again'), 'saved' => $of('saved')];
    }
}
