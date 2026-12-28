<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

use App\Modules\Inventory\Domain\Enums\ShownState;

/** What customers may know about a number of pieces. The exact number stays inside, except when only a few are left. */
final readonly class ShownStock
{
    private function __construct(
        public ShownState $state,
        /** For "Only 3 left", else null. Never made up. */
        public ?int $left,
        /** The most that one order can have. */
        public int $most,
    ) {}

    /**
     * @param  int  $fewFrom  from so many down the number is shown
     * @param  int  $maxPerOrder  pieces of one pack size from one seller in one order
     */
    public static function of(int $pieces, int $fewFrom, int $maxPerOrder): self
    {
        $pieces = max(0, $pieces);

        return new self(
            match (true) {
                $pieces === 0 => ShownState::SoldOut,
                $pieces <= $fewFrom => ShownState::FewLeft,
                default => ShownState::InStock,
            },
            $pieces > 0 && $pieces <= $fewFrom ? $pieces : null,
            min($pieces, $maxPerOrder),
        );
    }
}
