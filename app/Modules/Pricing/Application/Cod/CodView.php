<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Cod;

use App\Modules\Pricing\Application\Settings\SettingPlace;
use App\Modules\Pricing\Domain\Models\CodSetting;

/** Cash on delivery at one place: the default or a city. */
final readonly class CodView
{
    public function __construct(
        public SettingPlace $place,
        /** The setting that counts there. */
        public CodSetting $setting,
        public bool $own,
        /** Dark stores of the city; of the default: null. */
        public ?int $stores,
        public bool $mayEdit,
        public bool $onlinePaymentLive,
    ) {}
}
