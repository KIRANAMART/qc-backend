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

/** PUT /admin/v1/pricing/cod/default and /cod/cities/{city_id} */
final class SaveCodSetting
{
    public function __construct(
        private readonly SettingPlaces $places,
        private readonly SettingTransaction $transaction,
        private readonly RecordSettingChange $record,
        private readonly NeverWithoutPayment $payment,
    ) {}

    /**
     * @param  string|null  $cityId  null = the default
     * @param  int  $version  0 = the city has no own setting yet
     */
    public function __invoke(?string $cityId, bool $enabled, int $maxOrderPaise, int $version, ?string $note): void
    {
        $place = $this->places->findToChange($cityId === null ? RuleScope::All : RuleScope::City, $cityId);

        $this->transaction->run(function () use ($place, $enabled, $maxOrderPaise, $version, $note): void {
            $row = CodSetting::query()->where('city_id', $place->id)->first();
            if (($row->version ?? 0) !== $version) {
                throw SettingException::changedByOthers($row?->updated_by_name);
            }
            $before = ($row ?? CodSetting::query()->whereNull('city_id')->firstOrFail())->values();
            $after = ['enabled' => $enabled, 'max_order_paise' => $maxOrderPaise];
            if ($row !== null && $before === $after) {
                return;
            }
            $this->payment->check($before['enabled'], $enabled, $place->id);

            $values = [...$after, 'version' => $this->record->nextVersion(SettingSubject::Cod, $place->id), ...$this->record->by()];
            $action = $row === null ? SettingAction::Added : SettingAction::Changed;
            if ($row === null) {
                $row = CodSetting::query()->create(['city_id' => $place->id, ...$values]);
            } else {
                $row->update($values);
            }
            ($this->record)(SettingSubject::Cod, $action, $place->type->value, $place->id, $place->cityId, $before, $after, $note, $row);
        });
    }
}
