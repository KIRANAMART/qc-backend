<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;

/** A file that can't go on. Prices saved until then stay. */
final class FailPriceFile
{
    public function __construct(
        private readonly MovePriceFile $move,
        private readonly CountPriceFile $count,
        private readonly TellPriceFileOwner $tell,
    ) {}

    public function __invoke(string $id, string $problem): void
    {
        $file = PriceFile::query()->find($id);
        $failed = $file === null ? null : ($this->move)($file, [PriceFileStatus::Checking, PriceFileStatus::Running], PriceFileStatus::Failed, ['problem' => $problem, 'finished_at' => now(), 'counts' => ($this->count)($file)]);
        if ($failed !== null) {
            $this->tell->about($failed);
        }
    }
}
