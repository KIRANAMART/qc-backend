<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Modules\Pricing\Infrastructure\Jobs\RunPriceFile;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/pricing/price-files/{price_file}/check: after the upload, or again after something was corrected in the catalog. */
final class CheckPriceFile
{
    public function __construct(
        private readonly PriceFileStorage $storage,
        private readonly ReadPriceFile $read,
    ) {}

    public function __invoke(PriceFile $file): PriceFile
    {
        return DB::transaction(function () use ($file): PriceFile {
            $locked = PriceFile::query()->lockForUpdate()->findOrFail($file->id);
            $again = in_array($locked->status, [PriceFileStatus::Checked, PriceFileStatus::Cancelled, PriceFileStatus::Failed], true) && $locked->started_at === null && $locked->has_file;
            if (! $again && $locked->status !== PriceFileStatus::Uploading) {
                throw PriceFileException::wrongMoment($locked, 'be checked');
            }
            $contents = $again ? $this->storage->read($locked, PriceFileStorage::FILE) : $this->uploaded($locked);
            ['columns' => $columns, 'lines' => $lines] = ($this->read)($contents);
            if (! $again) {
                // Under a new key, so whoever still has the upload link can't swap the file.
                $this->storage->save($locked, PriceFileStorage::FILE, $contents);
                rescue(fn () => $this->storage->delete($locked, PriceFileStorage::INCOMING));
            }
            $locked->fill([
                'status' => PriceFileStatus::Checking, 'columns' => $columns, 'rows' => count($lines), 'counts' => null, 'has_file' => true, 'has_error_file' => false,
                'problem' => null, 'checked_at' => null, 'finished_at' => null, 'worked_at' => null,
            ])->save();
            RunPriceFile::dispatch($locked->id)->afterCommit();

            return $locked;
        });
    }

    private function uploaded(PriceFile $file): string
    {
        $size = $this->storage->size($file, PriceFileStorage::INCOMING);
        if ($size === null || $size === 0) {
            throw PriceFileException::badFile($size === 0 ? 'This file is empty.' : 'The file did not arrive. Send it again.');
        }
        if ($size > (int) config('pricing.files.max_bytes')) {
            throw PriceFileException::badFile('The file is larger than '.intdiv((int) config('pricing.files.max_bytes'), 1024 * 1024).' MB.');
        }

        return $this->storage->read($file, PriceFileStorage::INCOMING);
    }
}
