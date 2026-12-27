<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Fees;

use App\Modules\Pricing\Application\Settings\SettingPlace;
use App\Modules\Pricing\Domain\Enums\FeeKind;

/** The fees that count at a place, and where they come from. */
final readonly class PlaceFees
{
    /** @param  array<string, FeeSource>  $sources  by kind: delivery, charges */
    public function __construct(
        public SettingPlace $place,
        public bool $mayEdit,
        public array $sources,
    ) {}

    public function of(FeeKind $kind): FeeSource
    {
        return $this->sources[$kind->value];
    }
}
