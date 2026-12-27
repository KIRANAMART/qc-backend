<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Commission;

use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Pricing\Application\Settings\RecordSettingChange;
use App\Modules\Pricing\Application\Settings\SettingException;
use App\Modules\Pricing\Application\Settings\SettingTransaction;
use App\Modules\Pricing\Domain\Enums\SettingAction;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Domain\Models\CommissionRate;

/** PUT /admin/v1/pricing/commission/default. Counts for orders placed from now on. */
final class SetDefaultRate
{
    public function __construct(
        private readonly SettingTransaction $transaction,
        private readonly RecordSettingChange $record,
        private readonly FindsVendorShops $vendors,
        private readonly TellVendorsAboutRate $tell,
    ) {}

    public function __invoke(int $bps, int $version, ?string $note): void
    {
        $this->transaction->run(function () use ($bps, $version, $note): void {
            $row = CommissionRate::query()->whereNull('vendor_id')->firstOrFail();
            if ($row->version !== $version) {
                throw SettingException::changedByOthers($row->updated_by_name);
            }
            $old = $row->rate_bps;
            if ($old === $bps) {
                return;
            }
            $row->update(['rate_bps' => $bps, 'version' => $this->record->nextVersion(SettingSubject::Commission, null), ...$this->record->by()]);
            ($this->record)(SettingSubject::Commission, SettingAction::Changed, 'all', null, null, ['rate_bps' => $old], ['rate_bps' => $bps], $note, $row);

            $own = CommissionRate::query()->whereNotNull('vendor_id')->pluck('vendor_id')->all();
            $this->tell->changed(array_values(array_diff($this->vendors->allIds(), $own)), $old, $bps);
        });
    }
}
