<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Search\SearchSize;
use App\Modules\Catalog\Application\Search\SearchText;
use App\Modules\Catalog\Application\Search\SpellingDistance;

/*
 * KAN-412: how typed words are read.
 */

it('writes words the same way', function (string $typed, string $plain): void {
    expect(SearchText::plain($typed))->toBe($plain);
})->with([
    ['  Amul   GOLD ', 'amul gold'],
    ["Lay's Chips", 'lays chips'],
    ['Nescafé', 'nescafe'],
    ['500ml', '500 ml'],
    ['7up', '7 up'],
    ['Bread & Butter (fresh)', 'bread butter fresh'],
    ["x' | y:* & !z", 'x y z'],
    ['!!', ''],
    ["\xff\xfe", ''],
]);

it('takes a pack size out of the words', function (string $typed, ?string $size, string $rest): void {
    [$found, $left] = SearchSize::takeFrom($typed);

    expect($found?->text())->toBe($size)->and(SearchText::plain($left))->toBe($rest);
})->with([
    ['atta 10 kg', '10 kg', 'atta'],
    ['Milk 500ml', '500 ml', 'milk'],
    ['1.5 Litre water', '1.5 l', 'water'],
    ['250 gms paneer', '250 g', 'paneer'],
    ['eggs 6 pcs', '6 piece', 'eggs'],
    ['7up', null, '7 up'],
    ['0 kg rice', null, '0 kg rice'],
    ['5 star', null, '5 star'],
    ['maggi 2 minute', null, 'maggi 2 minute'],
]);

it('counts wrong letters', function (string $a, string $b, int $distance): void {
    expect(SpellingDistance::between($a, $b))->toBe($distance);
})->with([
    ['tomoto', 'tomato', 1],
    ['mlik', 'milk', 1],
    ['bred', 'bread', 1],
    ['milk', 'milk', 0],
    ['curd', 'bread', 4],
]);

it('forgives letters that are not typed yet', function (): void {
    expect(SpellingDistance::toStart('tomot', 'tomato'))->toBe(1)->and(SpellingDistance::between('tomot', 'tomato'))->toBe(2);
});
