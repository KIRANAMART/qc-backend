<?php

declare(strict_types=1);

use App\Modules\Pricing\Contracts\Cod\CashOnDelivery;
use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use App\Modules\Pricing\Domain\Settings\FeeBook;

/*
 * KAN-442: which fees count at a place, and the cash limit.
 */

function feeSet(FeeKind $kind, RuleScope $type, ?string $id, int $feePaise): FeeConfig
{
    return new FeeConfig(['kind' => $kind, 'scope_type' => $type, 'scope_id' => $id, 'slabs' => [['from_paise' => 0, 'fee_paise' => $feePaise]], 'handling_fee_paise' => $feePaise]);
}

it('takes the own fees of the store, else of the city, else the default', function (): void {
    $book = new FeeBook([
        feeSet(FeeKind::Delivery, RuleScope::Store, 'hsr', 2000),
        feeSet(FeeKind::Delivery, RuleScope::All, null, 2500),
        feeSet(FeeKind::Delivery, RuleScope::City, 'blr', 3000),
    ]);
    $fee = fn (?string $store, ?string $city): ?int => $book->for(FeeKind::Delivery, $store, $city)->slabs[0]['fee_paise'] ?? null;

    expect($fee('hsr', 'blr'))->toBe(2000)
        ->and($fee('indiranagar', 'blr'))->toBe(3000)
        ->and($fee('saket', 'del'))->toBe(2500)
        // Only vendors deliver there.
        ->and($fee(null, 'blr'))->toBe(3000)
        ->and($fee(null, null))->toBe(2500);
});

it('keeps the two kinds of fees apart', function (): void {
    $book = new FeeBook([
        feeSet(FeeKind::Delivery, RuleScope::All, null, 2500), feeSet(FeeKind::Charges, RuleScope::All, null, 500),
        feeSet(FeeKind::Delivery, RuleScope::City, 'blr', 3000), feeSet(FeeKind::Charges, RuleScope::Store, 'hsr', 700),
    ]);

    expect($book->for(FeeKind::Delivery, 'hsr', 'blr')->scope_type)->toBe(RuleScope::City)
        ->and($book->for(FeeKind::Charges, 'hsr', 'blr')->scope_type)->toBe(RuleScope::Store)
        ->and($book->for(FeeKind::Charges, null, 'blr')->scope_type)->toBe(RuleScope::All);
});

it('says so when the default is missing', function (): void {
    (new FeeBook([]))->for(FeeKind::Delivery, null, null);
})->throws(LogicException::class);

it('allows cash up to the limit, the limit included', function (): void {
    expect((new CashOnDelivery(true, 200000))->allows(200000))->toBeTrue()
        ->and((new CashOnDelivery(true, 200000))->allows(200001))->toBeFalse()
        ->and((new CashOnDelivery(false, 200000))->allows(100))->toBeFalse();
});
