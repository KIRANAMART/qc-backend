<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Fees;

use App\Modules\Pricing\Application\Settings\RecordSettingChange;
use App\Modules\Pricing\Application\Settings\SettingException;
use App\Modules\Pricing\Application\Settings\SettingPlace;
use App\Modules\Pricing\Application\Settings\SettingPlaces;
use App\Modules\Pricing\Application\Settings\SettingTransaction;
use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\SettingAction;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use App\Modules\Pricing\Domain\Settings\DeliveryFees;
use App\Modules\Pricing\Domain\Settings\ExtraCharges;
use App\Modules\Pricing\Domain\Settings\FeeBook;

/** PUT /admin/v1/pricing/fees/delivery and /charges: the default, or the own fees of a city or store. */
final class SaveFees
{
    public function __construct(
        private readonly SettingPlaces $places,
        private readonly SettingTransaction $transaction,
        private readonly RecordSettingChange $record,
    ) {}

    /** @param  int  $version  0 = the place has no own fees yet */
    public function __invoke(RuleScope $type, ?string $id, DeliveryFees|ExtraCharges $fees, int $version, ?string $note): SettingPlace
    {
        $place = $this->places->findToChange($type, $id);
        [$kind, $subject] = $fees instanceof DeliveryFees ? [FeeKind::Delivery, SettingSubject::Delivery] : [FeeKind::Charges, SettingSubject::Charges];

        $this->transaction->run(function () use ($place, $kind, $subject, $fees, $version, $note): void {
            $book = new FeeBook(FeeConfig::query()->where('kind', $kind)->get());
            $row = $book->own($kind, $place->type, $place->id);
            if (($row->version ?? 0) !== $version) {
                throw SettingException::changedByOthers($row?->updated_by_name);
            }
            $before = $book->for($kind, $place->storeId(), $place->cityId)->fees();
            if ($row !== null && $before == $fees) {
                return;
            }
            $values = [...$fees->toArray(), 'version' => $this->record->nextVersion($subject, $place->id), ...$this->record->by()];
            $action = $row === null ? SettingAction::Added : SettingAction::Changed;
            if ($row === null) {
                $row = FeeConfig::query()->create(['kind' => $kind, 'scope_type' => $place->type, 'scope_id' => $place->id, ...$values]);
            } else {
                $row->update($values);
            }
            ($this->record)($subject, $action, $place->type->value, $place->id, $place->cityId, $before->toArray(), $fees->toArray(), $note, $row);
        });

        return $place;
    }
}
