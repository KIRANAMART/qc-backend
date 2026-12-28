<?php

declare(strict_types=1);

use App\Modules\Inventory\Domain\Enums\ShownState;
use App\Modules\Inventory\Domain\ShownStock;

it('shows a number only when a few are left', function (int $pieces, ShownState $state, ?int $left, int $most): void {
    expect(ShownStock::of($pieces, fewFrom: 5, maxPerOrder: 10))->state->toBe($state)->left->toBe($left)->most->toBe($most);
})->with([
    'none' => [0, ShownState::SoldOut, null, 0],
    'below zero' => [-1, ShownState::SoldOut, null, 0],
    'one' => [1, ShownState::FewLeft, 1, 1],
    'five' => [5, ShownState::FewLeft, 5, 5],
    'six' => [6, ShownState::InStock, null, 6],
    'many' => [400, ShownState::InStock, null, 10],
]);
