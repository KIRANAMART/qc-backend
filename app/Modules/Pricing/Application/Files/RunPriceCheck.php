<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use Illuminate\Support\Facades\DB;

/** The check in the background. All in one go; safe to run twice. */
final class RunPriceCheck
{
    public function __construct(
        private readonly PriceFileStorage $storage,
        private readonly ReadPriceFile $read,
        private readonly CheckPriceLines $check,
        private readonly CountPriceFile $count,
        private readonly WritePriceErrors $errors,
        private readonly MovePriceFile $move,
    ) {}

    public function __invoke(PriceFile $file): void
    {
        $lines = ($this->read)($this->storage->read($file, PriceFileStorage::FILE))['lines'];
        try {
            DB::transaction(fn () => ($this->check)($file, $lines));
        } catch (PriceFileException $e) {
            ($this->move)($file, [PriceFileStatus::Checking], PriceFileStatus::Failed, ['problem' => $e->extensions()['errors'][0]['message'] ?? $e->getMessage(), 'finished_at' => now()]);

            return;
        }
        $hasErrorFile = ($this->errors)($file);
        ($this->move)($file, [PriceFileStatus::Checking], PriceFileStatus::Checked, ['checked_at' => now(), 'has_error_file' => $hasErrorFile, 'counts' => ($this->count)($file)]);
    }
}
