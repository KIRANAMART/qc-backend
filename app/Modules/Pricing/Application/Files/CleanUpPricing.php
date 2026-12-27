<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Modules\Pricing\Domain\Models\PriceUpdate;
use App\Modules\Pricing\Infrastructure\Jobs\RunPriceFile;
use App\Modules\Pricing\Infrastructure\Jobs\RunPriceUpdate;

/** Unfinished uploads after a day, files and their lines after 30 days, the list after 90, and work a dead worker left behind. */
final class CleanUpPricing
{
    private const LOST_AFTER_MINUTES = 15;

    public function __construct(private readonly PriceFileStorage $storage) {}

    /** @return array{uploads: int, files: int, removed: int, restarted: int} */
    public function __invoke(): array
    {
        $counts = ['uploads' => 0, 'files' => 0, 'removed' => 0, 'restarted' => 0];
        foreach (PriceFile::query()->where('status', PriceFileStatus::Uploading)->where('created_at', '<', now()->subDay())->lazyById() as $file) {
            $this->storage->delete($file);
            $file->delete();
            $counts['uploads']++;
        }

        // Two runs of the same work do no harm: each part is locked while it is saved.
        $lost = now()->subMinutes(self::LOST_AFTER_MINUTES);
        foreach (PriceFile::query()->whereIn('status', [PriceFileStatus::Checking, PriceFileStatus::Running])->whereRaw('coalesce(worked_at, updated_at) < ?', [$lost])->lazyById() as $file) {
            RunPriceFile::dispatch($file->id);
            $counts['restarted']++;
        }
        foreach (PriceUpdate::query()->whereNull('finished_at')->where('updated_at', '<', $lost)->lazyById() as $update) {
            RunPriceUpdate::dispatch($update->id);
            $counts['restarted']++;
        }
        PriceUpdate::query()->where('finished_at', '<', now()->subDays((int) config('pricing.files.keep_list_days')))->delete();

        $ended = PriceFile::query()->whereNotIn('status', [PriceFileStatus::Uploading, PriceFileStatus::Checking, PriceFileStatus::Running]);
        foreach ((clone $ended)->where('created_at', '<', now()->subDays((int) config('pricing.files.keep_list_days')))->lazyById() as $file) {
            $this->storage->delete($file);
            $file->delete();
            $counts['removed']++;
        }
        foreach ((clone $ended)->whereNull('cleaned_at')->where('created_at', '<', now()->subDays((int) config('pricing.files.keep_file_days')))->lazyById() as $file) {
            $this->storage->delete($file);
            $file->lines()->delete();
            $file->update(['has_file' => false, 'has_error_file' => false, 'cleaned_at' => now()]);
            $counts['files']++;
        }

        return $counts;
    }
}
