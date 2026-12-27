<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Cod;

use App\Modules\Pricing\Application\Settings\RecordSettingChange;
use App\Modules\Pricing\Application\Settings\SettingException;
use App\Modules\Pricing\Application\Settings\SettingPlaces;
use App\Modules\Pricing\Application\Settings\SettingTransaction;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\SettingAction;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Domain\Models\CodSetting;

/** POST /admin/v1/pricing/cod/cities/{city_id}/remove: the city uses the default again. */
final class RemoveCityCod
{
    public function __construct(
        private readonly SettingPlaces $places,
        private readonly SettingTransaction $transaction,
        private readonly RecordSettingChange $record,
        private readonly NeverWithoutPayment $payment,
    ) {}

    public function __invoke(string $cityId, int $version, ?string $note): void
    {
        $place = $this->places->findToChange(RuleScope::City, $cityId);

        $this->transaction->run(function () use ($place, $version, $note): void {
            $row = CodSetting::query()->where('city_id', $place->id)->first();
            if ($row?->version !== $version) {
                throw SettingException::changedByOthers($row?->updated_by_name);
            }
            $default = CodSetting::query()->whereNull('city_id')->firstOrFail()->values();
            $this->payment->check($row->enabled, $default['enabled'], $place->id);
            $row->delete();
            ($this->record)(SettingSubject::Cod, SettingAction::Removed, $place->type->value, $place->id, $place->cityId, $row->values(), $default, $note, $row);
        });
    }
}
