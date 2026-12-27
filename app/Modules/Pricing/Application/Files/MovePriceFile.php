<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use Illuminate\Support\Facades\DB;

/** Moves a file from one status to the next, once: two clicks, or a click and a worker, never both win. */
final class MovePriceFile
{
    /**
     * @param  list<PriceFileStatus>  $from
     * @param  array<string, mixed>  $fields
     * @return PriceFile|null null when it was not in one of these statuses any more
     */
    public function __invoke(PriceFile $file, array $from, PriceFileStatus $to, array $fields = []): ?PriceFile
    {
        return DB::transaction(function () use ($file, $from, $to, $fields): ?PriceFile {
            $locked = PriceFile::query()->lockForUpdate()->findOrFail($file->id);
            if (! in_array($locked->status, $from, true)) {
                return null;
            }
            $locked->fill([...$fields, 'status' => $to])->save();

            return $locked;
        });
    }
}
