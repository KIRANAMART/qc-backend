<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Commission;

use App\Modules\Pricing\Application\Settings\RecordSettingChange;
use App\Modules\Pricing\Application\Settings\SettingException;
use App\Modules\Pricing\Application\Settings\SettingTransaction;
use App\Modules\Pricing\Domain\Enums\SettingAction;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Domain\Models\CommissionRate;

/** POST /admin/v1/pricing/commission/vendor-rates/{vendor_id}/remove: the vendor pays the default again. */
final class RemoveVendorRate
{
    public function __construct(
        private readonly SettingTransaction $transaction,
        private readonly RecordSettingChange $record,
        private readonly TellVendorsAboutRate $tell,
    ) {}

    public function __invoke(string $vendorId, int $version, ?string $note): void
    {
        $this->transaction->run(function () use ($vendorId, $version, $note): void {
            $row = CommissionRate::query()->where('vendor_id', $vendorId)->first();
            if ($row?->version !== $version) {
                throw SettingException::changedByOthers($row?->updated_by_name);
            }
            $default = CommissionRate::query()->whereNull('vendor_id')->firstOrFail()->rate_bps;
            $row->delete();
            ($this->record)(SettingSubject::Commission, SettingAction::Removed, 'vendor', $vendorId, null, ['rate_bps' => $row->rate_bps], ['rate_bps' => $default], $note, $row);
            $this->tell->changed([$vendorId], $row->rate_bps, $default);
        });
    }
}
