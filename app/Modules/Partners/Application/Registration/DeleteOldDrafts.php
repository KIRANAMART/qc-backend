<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Application\Documents\DocumentFiles;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplicantSession;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationUpload;
use Illuminate\Support\Facades\DB;

/**
 * Daily: applications nobody sent, with their files, 30 days after the last save; uploads nobody finished;
 * and sessions that ended.
 */
final class DeleteOldDrafts
{
    public function __construct(private readonly DocumentFiles $files) {}

    /** @return array{applications: int, uploads: int, sessions: int} */
    public function __invoke(): array
    {
        $before = now()->subDays((int) config('partners.registration.draft_days'));
        $old = VendorApplication::query()->where('status', VendorApplicationStatus::Draft)->where('updated_at', '<', $before);

        $applications = 0;
        foreach ($old->pluck('id') as $id) {
            $applications += DB::transaction(function () use ($id, $before): int {
                // The vendor may have come back since the list was read.
                $draft = VendorApplication::query()->whereKey($id)->where('status', VendorApplicationStatus::Draft)
                    ->where('updated_at', '<', $before)->lockForUpdate()->first();
                if ($draft === null) {
                    return 0;
                }

                // Files first: when that fails, the row stays and the next run tries again.
                $this->files->deleteAllOf($draft->id);
                $draft->delete();

                return 1;
            });
        }

        // An hour of patience: a check of the file may still be running when the link ends.
        $uploads = VendorApplicationUpload::query()->where('expires_at', '<', now()->subHour())->get();
        foreach ($uploads as $upload) {
            $this->files->delete($upload->storage_key);
            $upload->delete();
        }

        $sessions = VendorApplicantSession::query()
            ->where('expires_at', '<', now())
            ->orWhere('last_used_at', '<', now()->subMinutes((int) config('partners.registration.session_idle_minutes')))
            ->delete();

        return ['applications' => $applications, 'uploads' => $uploads->count(), 'sessions' => (int) $sessions];
    }
}
