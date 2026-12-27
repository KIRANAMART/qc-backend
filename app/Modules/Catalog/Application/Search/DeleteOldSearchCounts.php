<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use Illuminate\Support\Facades\DB;

final class DeleteOldSearchCounts
{
    private const KEEP_DAYS = 90;

    /** @return int rows deleted */
    public function __invoke(): int
    {
        return DB::table('catalog.search_counts')->where('day', '<', now('Asia/Kolkata')->subDays(self::KEEP_DAYS)->toDateString())->delete();
    }
}
