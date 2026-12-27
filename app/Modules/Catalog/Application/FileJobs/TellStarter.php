<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Infrastructure\Notifications\FileJobEnded;
use App\Modules\Identity\Contracts\NotifiesStaff;

/** Email to who started the job, because a big file takes minutes. A mail that fails never fails the job. */
final class TellStarter
{
    public function __construct(private readonly NotifiesStaff $staff) {}

    public function about(FileJob $job): void
    {
        rescue(fn () => $this->staff->send($job->created_by_id, new FileJobEnded($job->displayNumber(), $job->file_name, $job->kind, $job->status, $job->counts ?? [], $job->problem)));
    }
}
