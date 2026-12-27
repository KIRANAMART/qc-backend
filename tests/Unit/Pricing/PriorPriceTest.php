<?php

declare(strict_types=1);

use App\Modules\Pricing\Domain\Quotes\PriorPrice;

/*
 * KAN-480: the lowest price of the 30 days before today's price started (wireframe KAN-466).
 */

/** @param  list<array{int, int}>  $history  days ago, price; the last one is the price of now */
function prior(array $history): ?PriorPrice
{
    $now = new DateTimeImmutable('2026-12-28 12:00');
    $lines = array_map(fn (array $line): array => [$now->modify("-{$line[0]} days"), $line[1]], $history);
    [$started, $price] = $lines[count($lines) - 1];

    return PriorPrice::of($price, $started, $lines, $now);
}

it('finds the lowest price', function (array $history, string $kind, int $lowest, int $fromDaysAgo, int $untilDaysAgo, bool $off): void {
    $prior = prior($history);
    $now = new DateTimeImmutable('2026-12-28 12:00');

    expect([$prior?->kind->value, $prior?->paise])->toBe([$kind, $lowest])
        ->and($prior?->from)->toEqual($now->modify("-{$fromDaysAgo} days"))->and($prior?->until)->toEqual($now->modify("-{$untilDaysAgo} days"))
        ->and($prior?->allowsOff(end($history)[1]))->toBe($off);
})->with([
    'lowered' => [[[100, 24000], [25, 22900], [8, 21900]], 'before_this_price', 22900, 38, 8, true],
    'the price that counted when the 30 days began' => [[[100, 21000], [10, 24000], [8, 21900]], 'before_this_price', 21000, 38, 8, false],
    'cheaper before the 30 days does not count' => [[[100, 10000], [38, 24000], [8, 21900]], 'before_this_price', 24000, 38, 8, true],
    'raised' => [[[100, 8200], [5, 8500]], 'before_this_price', 8200, 35, 5, false],
    'back at the lowest' => [[[100, 8200], [20, 9000], [5, 8200]], 'before_this_price', 8200, 35, 5, true],
    'exactly 30 days old' => [[[100, 9000], [30, 6000]], 'last_30_days', 6000, 30, 0, true],
    'old and never changed' => [[[400, 6000]], 'last_30_days', 6000, 30, 0, true],
    'on sale for 10 days, lowered yesterday' => [[[10, 7000], [1, 6600]], 'since_first_price', 7000, 10, 1, true],
]);

it('has nothing to compare for the first price', function (): void {
    expect(prior([[29, 4000]]))->toBeNull()->and(prior([[0, 4000]]))->toBeNull()
        ->and(PriorPrice::of(4000, new DateTimeImmutable, [], new DateTimeImmutable))->toBeNull();
});
