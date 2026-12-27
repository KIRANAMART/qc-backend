<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\FileJobException;
use App\Modules\Catalog\Application\FileJobs\JobFiles;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Infrastructure\Jobs\RunFileJob;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/catalog/imports/{import}/check: after the upload, or again after staff added a missing brand. Reads the
 * file at once, so a wrong file is told right away; the products are checked by a job.
 */
final class CheckImport
{
    public function __construct(
        private readonly JobFiles $files,
        private readonly ReadImportFile $read,
    ) {}

    public function __invoke(FileJob $job): FileJob
    {
        return DB::transaction(function () use ($job): FileJob {
            $locked = FileJob::query()->lockForUpdate()->findOrFail($job->id);
            $again = in_array($locked->status, [FileJobStatus::Checked, FileJobStatus::Cancelled, FileJobStatus::Failed], true) && $locked->started_at === null && $locked->has_file;
            if (! $again && $locked->status !== FileJobStatus::Uploading) {
                throw FileJobException::wrongMoment($locked, 'be checked');
            }

            if ($again) {
                $contents = $this->files->read($locked, JobFiles::FILE);
            } else {
                $contents = $this->uploaded($locked);
            }
            $locked = ($this->read)($locked, $contents);
            if (! $again) {
                // Under a new key, so whoever still has the upload link can't swap the file.
                $this->files->save($locked, JobFiles::FILE, $contents);
                rescue(fn () => $this->files->delete($locked, JobFiles::INCOMING));
            }

            $locked->fill(['status' => FileJobStatus::Checking, 'has_file' => true, 'has_error_file' => false, 'problem' => null, 'checked_at' => null, 'finished_at' => null, 'worked_at' => null])->save();
            RunFileJob::dispatch($locked->id)->afterCommit();

            return $locked;
        });
    }

    private function uploaded(FileJob $job): string
    {
        $size = $this->files->size($job, JobFiles::INCOMING);
        if ($size === null || $size === 0) {
            throw FileJobException::badFile($size === 0 ? 'This file is empty.' : 'The file did not arrive. Send it again.');
        }
        if ($size > (int) config('catalog.files.max_import_bytes')) {
            throw FileJobException::badFile('The file is larger than '.intdiv((int) config('catalog.files.max_import_bytes'), 1024 * 1024).' MB.');
        }

        return $this->files->read($job, JobFiles::INCOMING);
    }
}
