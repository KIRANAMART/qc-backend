<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Jobs;

use App\Modules\Identity\Contracts\ActsAsStaff;
use App\Modules\Identity\Contracts\StaffMayNotAct;
use App\Modules\Pricing\Application\Files\FailPriceFile;
use App\Modules\Pricing\Application\Files\RunPriceCheck;
use App\Modules\Pricing\Application\Files\SavePriceFile;
use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Checks or saves a price file, in the name of who started it. Queue "files" has one worker, so files wait for each other.
 * A big one takes several runs: after pricing.work_seconds it goes to the back.
 */
final class RunPriceFile implements ShouldQueue
{
    use Queueable;

    public const PERMISSIONS = ['pricing.price-list.edit'];

    public int $tries = 3;

    /** Below retry_after of the redis queue (90), else a second worker would start the same work. */
    public int $timeout = 80;

    public function __construct(public readonly string $priceFileId)
    {
        $this->onQueue('files');
    }

    /** @return list<int> seconds before the second and third try */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(ActsAsStaff $staff, RunPriceCheck $check, SavePriceFile $save, FailPriceFile $fail): void
    {
        $file = PriceFile::query()->find($this->priceFileId);
        if ($file === null || ! $file->status->isWorking()) {
            // Stopped, or another run finished it.
            return;
        }
        try {
            $finished = $staff->run($file->created_by_id, self::PERMISSIONS, function () use ($file, $check, $save): bool {
                if ($file->status === PriceFileStatus::Checking) {
                    $check($file);

                    return true;
                }

                return $save($file);
            });
        } catch (StaffMayNotAct) {
            $fail($file->id, "{$file->created_by_name} may not do this any more. Someone else can send the file again.");

            return;
        }
        if (! $finished) {
            self::dispatch($this->priceFileId);
        }
    }

    public function failed(?Throwable $e): void
    {
        app(FailPriceFile::class)($this->priceFileId, 'Something went wrong on our side. Try again; if it happens again, tell the technical team the number of this file.');
    }
}
