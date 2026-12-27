<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Domain\Enums\PackUnit;

/** "₹43.80 per kg", to compare sizes. Which unit the law wants is not checked yet. */
final readonly class UnitPrice
{
    private function __construct(
        public int $paise,
        /** @var '100 g'|'kg'|'100 ml'|'l'|'piece'|'pack' */
        public string $per,
    ) {}

    /** From 1 kg or 1 l per kg or l, below that per 100 g or 100 ml. Null when it would only repeat the price. */
    public static function of(int $pricePaise, float $size, PackUnit $unit): ?self
    {
        [$kind, $amount] = $unit->measure($size);
        [$step, $per] = match (true) {
            $kind === 'weight' => $amount >= 1000 ? [1000, 'kg'] : [100, '100 g'],
            $kind === 'volume' => $amount >= 1000 ? [1000, 'l'] : [100, '100 ml'],
            default => [1, $kind],
        };

        return $step === 1 && $amount <= 1 ? null : new self((int) round($pricePaise * $step / $amount), $per);
    }
}
