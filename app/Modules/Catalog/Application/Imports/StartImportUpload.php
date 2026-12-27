<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\FileLink;
use App\Modules\Catalog\Application\FileJobs\JobFiles;
use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Identity\Contracts\CurrentStaffMember;

/** POST /admin/v1/catalog/imports: a link to send the file straight to storage. */
final class StartImportUpload
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly JobFiles $files,
    ) {}

    /** @param  'add_new'|'add_and_change'  $mode */
    public function __invoke(string $fileName, string $mode): StartedImport
    {
        $job = FileJob::query()->create([
            'kind' => FileJobKind::Import,
            'status' => FileJobStatus::Uploading,
            'file_name' => $fileName,
            'options' => ['mode' => $mode],
            'created_by_id' => $this->staff->id(),
            'created_by_name' => $this->staff->name(),
        ])->refresh();
        $expiresAt = now()->addMinutes((int) config('catalog.media.link_minutes'));

        return new StartedImport($job, new FileLink($this->files->uploadUrl($job, $expiresAt), $fileName, $expiresAt));
    }
}
