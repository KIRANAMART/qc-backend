<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

/** What a line of a stock file wants to change. */
final readonly class StockLinePlan
{
    /**
     * @param  int|null  $onHand  null = the number stays
     * @param  bool|null  $soldOut  null = the switch stays
     * @param  bool  $changesLowAt  to $lowAt, which is null for "no warning"
     * @param  'moved'|'large'|null  $lookAgain
     */
    public function __construct(
        public ?int $onHand,
        public ?bool $soldOut,
        public bool $changesLowAt,
        public ?int $lowAt,
        public int $toSell,
        public ?string $lookAgain,
    ) {}

    public function changesNothing(): bool
    {
        return $this->onHand === null && $this->soldOut === null && ! $this->changesLowAt;
    }
}
