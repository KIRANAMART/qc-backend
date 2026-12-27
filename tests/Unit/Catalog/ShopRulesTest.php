<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Shop\Discount;
use App\Modules\Catalog\Application\Shop\PriceStep;
use App\Modules\Catalog\Application\Shop\UnitPrice;
use App\Modules\Catalog\Domain\Enums\PackUnit;

it('rounds a discount down, and knows none above MRP or without one', function (int $price, ?int $mrp, int $percent): void {
    expect(Discount::percent($price, $mrp))->toBe($percent);
})->with([[9501, 10000, 4], [9500, 10000, 5], [10000, 10000, 0], [11000, 10000, 0], [5000, null, 0]]);

it('gives the price per kg, litre, 100 g, 100 ml or piece', function (int $price, float $size, PackUnit $unit, ?array $answer): void {
    $perUnit = UnitPrice::of($price, $size, $unit);
    expect($perUnit === null ? null : [$perUnit->paise, $perUnit->per])->toBe($answer);
})->with([
    [21900, 5, PackUnit::Kilogram, [4380, 'kg']],
    [2800, 500, PackUnit::Millilitre, [560, '100 ml']],
    [5600, 1000, PackUnit::Gram, [5600, 'kg']],
    [9000, 0.5, PackUnit::Litre, [1800, '100 ml']],
    [8000, 12, PackUnit::Piece, [667, 'piece']],
    [8000, 1, PackUnit::Piece, null],
    [8000, 1, PackUnit::Pack, null],
]);

it('makes up to four price steps without an empty one', function (): void {
    $steps = PriceStep::for([1500, 2500, 4000, 6000, 9000, 15000, 30000, 80000]);
    expect(count($steps))->toBeLessThanOrEqual(4)->and($steps[0]->from)->toBe(0)->and(end($steps)->to)->toBeNull();
    foreach ($steps as $index => $step) {
        expect(PriceStep::fromText($step->text()))->toEqual($step);
        if ($index > 0) {
            expect($step->from)->toBe($steps[$index - 1]->to + 1);
        }
    }
    expect(array_map(fn (PriceStep $step): string => $step->text(), PriceStep::for([3000, 3100])))->toBe(['0-'])
        ->and(PriceStep::for([]))->toBe([]);
});
