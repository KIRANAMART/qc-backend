<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Quotes;

use DateTimeImmutable;

/**
 * The lowest price of 30 days that stands next to a struck MRP (wireframe KAN-440). The law asks for it from 1 January 2027; if
 * "% off MRP" needs it is for a lawyer to say, so we take the careful way.
 */
final readonly class PriorPrice
{
    public const DAYS = 30;

    private function __construct(
        public PriorPriceKind $kind,
        public int $paise,
        public DateTimeImmutable $from,
        public DateTimeImmutable $until,
    ) {}

    /**
     * @param  DateTimeImmutable  $startedAt  since when the price of now counts
     * @param  list<array{DateTimeImmutable, int}>  $history  when a price began, and the price; oldest first
     * @return self|null null = the first price ever, for less than 30 days: nothing to compare with
     */
    public static function of(int $pricePaise, DateTimeImmutable $startedAt, array $history, DateTimeImmutable $now): ?self
    {
        $days = '-'.self::DAYS.' days';
        if ($startedAt <= $now->modify($days)) {
            return new self(PriorPriceKind::Last30Days, $pricePaise, $now->modify($days), $now);
        }

        $from = $startedAt->modify($days);
        // The price that already counted when the 30 days began, then every one that began in them.
        $atStart = null;
        $inside = [];
        foreach ($history as [$began, $paise]) {
            if ($began <= $from) {
                $atStart = $paise;
            } elseif ($began < $startedAt) {
                $inside[] = [$began, $paise];
            }
        }
        if ($atStart !== null) {
            return new self(PriorPriceKind::Before, min([$atStart, ...array_column($inside, 1)]), $from, $startedAt);
        }

        return $inside === [] ? null : new self(PriorPriceKind::SinceFirstPrice, min(array_column($inside, 1)), $inside[0][0], $startedAt);
    }

    /** "% off" would mislead while customers could buy it cheaper just before. */
    public function allowsOff(int $pricePaise): bool
    {
        return $pricePaise <= $this->paise;
    }
}
