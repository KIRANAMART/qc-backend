<?php

declare(strict_types=1);

use App\Modules\Pricing\Domain\Enums\Rounding;
use App\Modules\Pricing\Domain\Enums\RuleMethod;
use App\Modules\Pricing\Domain\PriceMath;

it('rounds to whole rupees', function (Rounding $rounding, int $paise, int $expected): void {
    expect($rounding->apply($paise))->toBe($expected);
})->with([
    [Rounding::None, 3333, 3333],
    [Rounding::Nearest, 3349, 3300], [Rounding::Nearest, 3350, 3400],
    [Rounding::Down, 3399, 3300], [Rounding::Up, 3301, 3400], [Rounding::Up, 3300, 3300],
    // Ends in 9 from 20 rupees.
    [Rounding::Nine, 1950, 2000], [Rounding::Nine, 2000, 1900], [Rounding::Nine, 2399, 1900], [Rounding::Nine, 2400, 2900], [Rounding::Nine, 23100, 22900], [Rounding::Nine, 23400, 23900],
]);

it('works a price out from the buying cost or the MRP', function (): void {
    expect(PriceMath::byRule(RuleMethod::Markup, 1250, Rounding::None, 2000, 5000))->toBe(2250)
        ->and(PriceMath::byRule(RuleMethod::Markup, 1250, Rounding::None, null, 5000))->toBe(5000)
        ->and(PriceMath::byRule(RuleMethod::OffMrp, 333, Rounding::None, null, 9999))->toBe(9666);
});

it('knows the lowest price of a discount and never promises too much', function (): void {
    expect(PriceMath::lowest(3800, 20))->toBe(3040)
        ->and(PriceMath::lowest(3333, 20))->toBe(2667)
        ->and(PriceMath::lowest(3800, null))->toBe(1)
        ->and(PriceMath::percentOff(3333, 5000))->toBe(33)
        ->and(PriceMath::percentOff(5000, 5000))->toBe(0);
});

it('finds changes of more than half unusual', function (): void {
    expect(PriceMath::isUnusual(3200, 320))->toBeTrue()
        ->and(PriceMath::isUnusual(3200, 1600))->toBeFalse()
        ->and(PriceMath::isUnusual(3200, 4801))->toBeTrue()
        ->and(PriceMath::isUnusual(null, 1))->toBeFalse();
});
