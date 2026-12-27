<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;

/** POST /admin/v1/pricing/price-files/{price_file}/stop. The worker notices it within a second or two; saved prices stay. */
final class StopPriceFile
{
    public function __construct(
        private readonly MovePriceFile $move,
        private readonly CountPriceFile $count,
        private readonly PriceFileAudit $audit,
    ) {}

    public function __invoke(PriceFile $file): PriceFile
    {
        $stopped = ($this->move)($file, [PriceFileStatus::Running], PriceFileStatus::Stopped, ['finished_at' => now()]);
        if ($stopped !== null) {
            $stopped->update(['counts' => ($this->count)($stopped)]);
            $this->audit->record('stopped', $stopped);

            return $stopped;
        }

        return ($this->move)($file, [PriceFileStatus::Uploading, PriceFileStatus::Checking, PriceFileStatus::Checked], PriceFileStatus::Cancelled, ['finished_at' => now()])
            ?? throw PriceFileException::wrongMoment($file->refresh(), 'be stopped');
    }
}
