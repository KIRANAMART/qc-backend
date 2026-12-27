<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Cod;

use App\Modules\Payments\Contracts\ChecksOnlinePayments;
use App\Modules\Pricing\Application\Settings\SettingPlace;
use App\Modules\Pricing\Application\Settings\SettingPlaces;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\CodSetting;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** GET /admin/v1/pricing/cod: the default first, then every city A to Z. */
final class ListCodSettings
{
    public function __construct(
        private readonly SettingPlaces $places,
        private readonly FindsDarkStores $stores,
        private readonly ChecksOnlinePayments $online,
    ) {}

    /** @return list<CodView> */
    public function __invoke(): array
    {
        return $this->describe(array_values(array_filter($this->places->all(), fn (SettingPlace $place): bool => $place->type !== RuleScope::Store)));
    }

    public function one(?string $cityId): CodView
    {
        return $this->describe([$this->places->find($cityId === null ? RuleScope::All : RuleScope::City, $cityId)])[0];
    }

    /**
     * @param  list<SettingPlace>  $places
     * @return ($places is non-empty-list ? non-empty-list<CodView> : list<CodView>)
     */
    private function describe(array $places): array
    {
        $settings = CodSetting::query()->get()->keyBy(fn (CodSetting $setting): string => (string) $setting->city_id);
        $stores = array_count_values(array_map(fn (DarkStoreSummary $store): string => $store->cityId, $this->stores->all()));

        return array_map(fn (SettingPlace $place): CodView => new CodView(
            $place, $settings[(string) $place->id] ?? $settings[''], isset($settings[(string) $place->id]), $place->id === null ? null : $stores[$place->id] ?? 0,
            $this->places->mayEdit($place), $this->online->areLive($place->id)), $places);
    }
}
