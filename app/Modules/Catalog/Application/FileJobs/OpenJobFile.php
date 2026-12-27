<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Domain\Models\FileJob;

/** Download links: the exported or imported file, and the lines an import left out. */
final class OpenJobFile
{
    public function __construct(private readonly JobFiles $files) {}

    public function file(FileJob $job): FileLink
    {
        return $job->has_file ? $this->link($job, JobFiles::FILE, $job->file_name) : throw FileJobException::noFile();
    }

    public function problems(FileJob $job): FileLink
    {
        return $job->has_error_file
            ? $this->link($job, JobFiles::PROBLEMS, pathinfo($job->file_name, PATHINFO_FILENAME).'-to-correct.csv')
            : throw FileJobException::noFile();
    }

    private function link(FileJob $job, string $file, string $name): FileLink
    {
        $expiresAt = now()->addMinutes((int) config('catalog.media.link_minutes'));

        return new FileLink($this->files->downloadUrl($job, $file, $name, $expiresAt), $name, $expiresAt);
    }
}
