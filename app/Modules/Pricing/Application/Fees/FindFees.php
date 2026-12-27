<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Fees;

use App\Modules\Pricing\Application\Settings\SettingsCache;
use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Settings\DeliveryFees;
use App\Modules\Pricing\Domain\Settings\ExtraCharges;
use App\Modules\Pricing\Domain\Settings\FeeBook;

/** The fees for a bill (KAN-444), from the cache. */
final class FindFees
{
    public function __construct(private readonly SettingsCache $settings) {}

    /**
     * @param  string|null  $storeId  the dark store of the address; null = only vendors deliver there, then the city decides
     * @param  string|null  $cityId  null = no city of ours is near, then the default counts
     */
    public function __invoke(?string $storeId, ?string $cityId): FeesThere
    {
        $book = new FeeBook($this->settings->fees());
        $delivery = $book->for(FeeKind::Delivery, $storeId, $cityId)->fees();
        $charges = $book->for(FeeKind::Charges, $storeId, $cityId)->fees();
        assert($delivery instanceof DeliveryFees && $charges instanceof ExtraCharges);

        return new FeesThere($delivery, $charges, (int) config('pricing.settings.fees_gst_percent'));
    }
}
