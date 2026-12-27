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
use App\Modules\Pricing\Domain\Settings\FeeBook;

/** POST /admin/v1/pricing/fees/remove-own: the store uses the fees of its city again, the city the default. */
final class RemoveOwnFees
{
    public function __construct(
        private readonly SettingPlaces $places,
        private readonly SettingTransaction $transaction,
        private readonly RecordSettingChange $record,
    ) {}

    /** @param  RuleScope::City|RuleScope::Store  $type */
    public function __invoke(FeeKind $kind, RuleScope $type, string $id, int $version, ?string $note): SettingPlace
    {
        $place = $this->places->findToChange($type, $id);

        $this->transaction->run(function () use ($place, $kind, $version, $note): void {
            $row = FeeConfig::query()->where('kind', $kind)->where('scope_type', $place->type)->where('scope_id', $place->id)->first();
            if ($row?->version !== $version) {
                throw SettingException::changedByOthers($row?->updated_by_name);
            }
            $row->delete();
            $now = (new FeeBook(FeeConfig::query()->where('kind', $kind)->get()))->for($kind, $place->storeId(), $place->cityId);
            ($this->record)($kind === FeeKind::Delivery ? SettingSubject::Delivery : SettingSubject::Charges, SettingAction::Removed,
                $place->type->value, $place->id, $place->cityId, $row->fees()->toArray(), $now->fees()->toArray(), $note, $row);
        });

        return $place;
    }
}
