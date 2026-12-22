<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Stores\Application\Stores\StoreAudit;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreTimings;
use App\Support\OpeningHours\WeeklyHours;
use Illuminate\Support\Facades\DB;

/** PUT /admin/v1/stores/{id}/timings: all seven days together. The store status never changes here. */
final class SaveOpeningHours
{
    public function __construct(
        private readonly StoreAudit $audit,
        private readonly CurrentStaffMember $staff,
    ) {}

    /** @param  int|null  $version  the version the editor loaded, null when there were no hours yet */
    public function __invoke(DarkStore $store, WeeklyHours $week, ?int $version): void
    {
        DB::transaction(function () use ($store, $week, $version): void {
            // The store row is the lock: the hours may not exist yet.
            $store = DarkStore::query()->lockForUpdate()->findOrFail($store->id);
            $timings = $store->timings ?? new StoreTimings(['store_id' => $store->id]);

            if (($timings->exists ? $timings->version : null) !== $version) {
                throw TimingsException::hoursChangedByOthers();
            }

            $before = $timings->exists ? $timings->week->describe() : [];

            if ($week->describe() === $before) {
                return;
            }

            $timings->week = $week;
            $timings->version = ($version ?? 0) + 1;
            $timings->updated_by_id = $this->staff->id();
            $timings->updated_by_name = $this->staff->name();
            $timings->save();

            $this->audit->change('store.hours_saved', $store, $before, $week->describe());
        });
    }
}
