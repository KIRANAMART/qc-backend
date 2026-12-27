<?php

declare(strict_types=1);

use App\Modules\Pricing\Contracts\Quotes\FeeTable;
use App\Modules\Pricing\Contracts\Quotes\LineStatus;
use App\Modules\Pricing\Contracts\Quotes\QuoteChange;
use App\Modules\Pricing\Contracts\Quotes\QuoteChanges;
use App\Modules\Pricing\Contracts\Quotes\QuoteLine;
use App\Modules\Pricing\Domain\Quotes\BillCalculator;
use App\Modules\Pricing\Domain\Quotes\CompareBills;

/*
 * KAN-479: what changed since the last bill, and when the customer has to say yes (wireframe KAN-468).
 */

require_once __DIR__.'/../../Support/quotes.php';

/** @param  array<string, array{int, int}>  $items  name => price seen, price now */
function compared(array $items, ?FeeTable $seenFees = null): QuoteChanges
{
    $lines = [];
    foreach ($items as $name => [$seen, $now]) {
        $lines[] = [new QuoteLine($name, null, 1, LineStatus::Ok, pricePaise: $now), $seen];
    }
    $before = array_sum(array_column($items, 0));
    $now = array_sum(array_column($items, 1));

    return CompareBills::changes($lines, BillCalculator::bill($before, $before, 0, $seenFees ?? firstFees()), BillCalculator::bill($now, $now, 0, firstFees()));
}

/** @return list<array{string, int, int}> */
function told(QuoteChanges $changes): array
{
    return array_map(fn (QuoteChange $change): array => [$change->packSizeId ?? $change->kind->value, $change->beforePaise, $change->nowPaise], $changes->changes);
}

it('says nothing when nothing changed', function (): void {
    $same = compared(['atta' => [21900, 21900]]);

    expect($same->changes)->toBe([])->and($same->needsYes)->toBeFalse()->and($same->toPayBeforePaise)->toBe(22400);
});

it('needs a yes for one paisa more, also when the whole bill is lower', function (): void {
    expect(compared(['atta' => [21900, 21901]])->needsYes)->toBeTrue()
        ->and(compared(['atta' => [21900, 22900], 'ghee' => [34000, 30000]])->needsYes)->toBeTrue();
});

it('needs no yes for lower prices', function (): void {
    $lower = compared(['atta' => [25900, 21900]]);

    expect($lower->needsYes)->toBeFalse()->and(told($lower))->toBe([['atta', 25900, 21900]]);
});

it('needs a yes when a cheaper item ends free delivery', function (): void {
    $changes = compared(['paneer' => [8900, 8500], 'butter' => [11200, 11200]]);

    expect($changes->needsYes)->toBeTrue()->and($changes->toPayBeforePaise)->toBe(20600)
        ->and(told($changes))->toBe([['delivery_fee', 0, 1500], ['paneer', 8900, 8500]]);
});

it('tells higher fees first, then higher prices, then lower ones, the largest first', function (): void {
    $seen = new FeeTable([['from_paise' => 0, 'fee_paise' => 0]], null, null, 700);
    $changes = compared(['milk' => [2800, 2600], 'rice' => [3000, 4400], 'atta' => [3000, 3100], 'ghee' => [4000, 1000]], $seen);

    expect(array_column(told($changes), 0))->toBe(['delivery_fee', 'rice', 'atta', 'ghee', 'handling_fee', 'milk']);
});
