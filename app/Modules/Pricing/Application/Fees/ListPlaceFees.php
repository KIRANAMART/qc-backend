<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Fees;

use App\Modules\Pricing\Application\Settings\SettingPlace;
use App\Modules\Pricing\Application\Settings\SettingPlaces;
use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use App\Modules\Pricing\Domain\Settings\FeeBook;

/** Every place the staff member can look at, with the fees that count there. */
final class ListPlaceFees
{
    public function __construct(private readonly SettingPlaces $places) {}

    /** @return list<PlaceFees> all cities first, then each city A to Z with its stores by code */
    public function __invoke(): array
    {
        return $this->describe($this->places->all());
    }

    public function one(RuleScope $type, ?string $id): PlaceFees
    {
        return $this->describe([$this->places->find($type, $id)])[0];
    }

    /**
     * @param  list<SettingPlace>  $places
     * @return ($places is non-empty-list ? non-empty-list<PlaceFees> : list<PlaceFees>)
     */
    private function describe(array $places): array
    {
        // From the database, not from the cache: staff see what they just saved.
        $book = new FeeBook(FeeConfig::query()->get());

        return array_map(function (SettingPlace $place) use ($book): PlaceFees {
            $sources = [];
            foreach (FeeKind::cases() as $kind) {
                $own = $book->own($kind, $place->type, $place->id);
                $sources[$kind->value] = new FeeSource(
                    set: $own ?? $book->for($kind, $place->storeId(), $place->cityId),
                    own: $own !== null,
                    otherwise: $own === null || $place->type === RuleScope::All ? null : $book->for($kind, null, $place->type === RuleScope::Store ? $place->cityId : null),
                );
            }

            return new PlaceFees($place, $this->places->mayEdit($place), $sources);
        }, $places);
    }
}
