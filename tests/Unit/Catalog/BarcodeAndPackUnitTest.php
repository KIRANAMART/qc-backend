<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Barcode;
use App\Modules\Catalog\Domain\Enums\PackUnit;

it('knows real barcode numbers', function (string $code, bool $valid): void {
    expect(Barcode::isValid($code))->toBe($valid);
})->with([
    'EAN-8' => ['96385074', true],
    'UPC-A' => ['012345678905', true],
    'EAN-13' => ['8901262010016', true],
    'GTIN-14' => ['10012345678902', true],
    'wrong check digit' => ['8901262010017', false],
    'two digits swapped' => ['8901262010106', false],
    'eleven digits' => ['12345678905', false],
    'letters' => ['89012620100A6', false],
    'line break at the end' => ["8901262010016\n", false],
    'empty' => ['', false],
]);

it('gives the same amount the same text', function (): void {
    expect(PackUnit::Litre->amount(0.5))->toBe(PackUnit::Millilitre->amount(500))
        ->and(PackUnit::Kilogram->amount(0.001))->toBe(PackUnit::Gram->amount(1))
        ->and(PackUnit::Gram->amount(500))->not->toBe(PackUnit::Millilitre->amount(500))
        ->and(PackUnit::Piece->amount(6))->not->toBe(PackUnit::Pack->amount(6));
});
