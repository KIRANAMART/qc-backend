<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Stores\Application\Stores\StoreAudit;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreTimings;
use App\Modules\Stores\Domain\OpeningHours\DayHours;
use App\Modules\Stores\Domain\OpeningHours\WeeklyHours;
use Illuminate\Support\Facades\DB;

/** PUT /admin/v1/stores/{id}/timings: all seven days together. The store status never changes here. */
final class SaveOpeningHours
{
    private const DAY_NAMES = [1 => 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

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

            $before = $timings->exists ? self::snapshot($timings->week) : [];

            if (self::snapshot($week) === $before) {
                return;
            }

            $timings->week = $week;
            $timings->version = ($version ?? 0) + 1;
            $timings->updated_by_id = $this->staff->id();
            $timings->updated_by_name = $this->staff->name();
            $timings->save();

            $this->audit->change('store.hours_saved', $store, $before, self::snapshot($week));
        });
    }

    /** @return array<string, string> "monday" => "06:00 to 00:00" */
    private static function snapshot(WeeklyHours $week): array
    {
        $days = [];
        foreach ($week->days as $weekday => $hours) {
            $days[self::DAY_NAMES[$weekday]] = match (true) {
                $hours === null => 'closed',
                $hours->isAllDay() => '24 hours',
                default => DayHours::time($hours->opens).' to '.DayHours::time($hours->closes),
            };
        }

        return $days;
    }
}
