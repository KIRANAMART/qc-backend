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
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** PUT /admin/v1/pricing/commission/vendor-rates/{vendor_id}: a rate agreed with one vendor. */
final class SetVendorRate
{
    public function __construct(
        private readonly SettingTransaction $transaction,
        private readonly RecordSettingChange $record,
        private readonly FindsVendorShops $vendors,
        private readonly TellVendorsAboutRate $tell,
    ) {}

    /** @param  int  $version  0 = the vendor has no own rate yet */
    public function __invoke(string $vendorId, int $bps, int $version, ?string $note): void
    {
        $vendor = $this->vendors->byIds([$vendorId])[$vendorId] ?? throw new ModelNotFoundException;

        $this->transaction->run(function () use ($vendor, $bps, $version, $note): void {
            $row = CommissionRate::query()->where('vendor_id', $vendor->id)->first();
            if ($row !== null && $version === 0) {
                throw SettingException::rateExists($vendor->name, $row->rate_bps);
            }
            if (($row->version ?? 0) !== $version) {
                throw SettingException::changedByOthers($row?->updated_by_name);
            }
            if ($row?->rate_bps === $bps) {
                return;
            }
            $old = $row->rate_bps ?? CommissionRate::query()->whereNull('vendor_id')->firstOrFail()->rate_bps;
            $values = ['rate_bps' => $bps, 'version' => $this->record->nextVersion(SettingSubject::Commission, $vendor->id), ...$this->record->by()];
            $action = $row === null ? SettingAction::Added : SettingAction::Changed;
            if ($row === null) {
                $row = CommissionRate::query()->create(['vendor_id' => $vendor->id, ...$values]);
            } else {
                $row->update($values);
            }
            ($this->record)(SettingSubject::Commission, $action, 'vendor', $vendor->id, null, ['rate_bps' => $old], ['rate_bps' => $bps], $note, $row);
            $this->tell->changed([$vendor->id], $old, $bps);
        });
    }
}
