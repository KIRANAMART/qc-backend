<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Modules\Pricing\Infrastructure\Jobs\RunPriceFile;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/pricing/price-files/{price_file}/start: after the check, or to go on after a stop or an error. */
final class StartPriceFile
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly CountPriceFile $count,
        private readonly PriceFileAudit $audit,
    ) {}

    public function __invoke(PriceFile $file, bool $confirmLookAgain): PriceFile
    {
        return DB::transaction(function () use ($file, $confirmLookAgain): PriceFile {
            $locked = PriceFile::query()->lockForUpdate()->findOrFail($file->id);
            if ($locked->status === PriceFileStatus::Running) {
                // A second click.
                return $locked;
            }
            $goOn = $locked->started_at !== null && $locked->cleaned_at === null && in_array($locked->status, [PriceFileStatus::Stopped, PriceFileStatus::Failed], true);
            if (! $goOn && $locked->status !== PriceFileStatus::Checked) {
                throw PriceFileException::wrongMoment($locked, 'be started');
            }
            // Going on is fine later too: a price that changed since the check is left out.
            if (! $goOn && ($locked->checked_at === null || $locked->checked_at->lt(now()->subHours((int) config('pricing.files.check_hours'))))) {
                throw PriceFileException::checkTooOld();
            }
            $counts = ($this->count)($locked);
            if ($counts['change'] === 0) {
                throw PriceFileException::nothingToSave();
            }
            if (! $goOn && $counts['look_again'] > 0 && ! $confirmLookAgain) {
                throw PriceFileException::needsConfirmation($counts['look_again']);
            }
            $locked->fill([
                'status' => PriceFileStatus::Running, 'started_at' => $locked->started_at ?? now(), 'finished_at' => null, 'worked_at' => null, 'problem' => null, 'counts' => $counts,
                // The job works in the name of who pressed the button.
                'created_by_id' => $this->staff->id(), 'created_by_name' => $this->staff->name(),
            ])->save();
            $this->audit->record('started', $locked);
            RunPriceFile::dispatch($locked->id)->afterCommit();

            return $locked;
        });
    }
}
