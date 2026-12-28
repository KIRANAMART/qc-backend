<?php

declare(strict_types=1);

/*
 * Module borders (doc 04): a module may use another module ONLY through its Contracts.
 */

$modules = array_map('basename', glob(dirname(__DIR__, 2).'/app/Modules/*', GLOB_ONLYDIR) ?: []);
$layers = ['Domain', 'Application', 'Infrastructure', 'Http'];

foreach ($modules as $module) {
    $othersInternals = [];

    foreach ($modules as $other) {
        if ($other === $module) {
            continue;
        }

        foreach ($layers as $layer) {
            $othersInternals[] = "App\\Modules\\{$other}\\{$layer}";
        }
    }

    arch("{$module} uses other modules only through their Contracts")
        ->expect("App\\Modules\\{$module}")
        ->not->toUse($othersInternals);

    arch("{$module} Domain does not depend on Http or Infrastructure")
        ->expect("App\\Modules\\{$module}\\Domain")
        ->not->toUse([
            "App\\Modules\\{$module}\\Http",
            "App\\Modules\\{$module}\\Infrastructure",
            'Illuminate\\Http',
        ]);
}

// KAN-444: a bill comes only from the contract QuotePrices, a kept one from HoldsPrices.
arch('Cart, Orders and Payments use only the Contracts of Pricing')
    ->expect('App\\Modules\\Pricing')
    ->not->toBeUsedIn(['App\\Modules\\Cart', 'App\\Modules\\Orders', 'App\\Modules\\Payments'])
    ->ignoring('App\\Modules\\Pricing\\Contracts');

arch('the quote contracts show nothing from inside Pricing')
    ->expect('App\\Modules\\Pricing\\Contracts\\Quotes')
    ->not->toUse(['App\\Modules\\Pricing\\Domain', 'App\\Modules\\Pricing\\Application', 'App\\Modules\\Pricing\\Http', 'App\\Modules\\Pricing\\Infrastructure']);

// KAN-503: stock is asked for, reserved, committed, released and packed only through the contracts.
arch('Cart, Orders and Payments use only the Contracts of Inventory')
    ->expect('App\\Modules\\Inventory')
    ->not->toBeUsedIn(['App\\Modules\\Cart', 'App\\Modules\\Orders', 'App\\Modules\\Payments'])
    ->ignoring('App\\Modules\\Inventory\\Contracts');

arch('the reservation classes stay inside Inventory')
    ->expect(['App\\Modules\\Inventory\\Application\\Reservations', 'App\\Modules\\Inventory\\Domain\\Models\\StockReservation', 'App\\Modules\\Inventory\\Domain\\Models\\StockReservationLine'])
    ->toOnlyBeUsedIn('App\\Modules\\Inventory');

arch('the stock contracts are interfaces')
    ->expect(['App\\Modules\\Inventory\\Contracts\\Stock\\CheckAvailability', 'App\\Modules\\Inventory\\Contracts\\Stock\\ReserveStock', 'App\\Modules\\Inventory\\Contracts\\Stock\\CommitStock',
        'App\\Modules\\Inventory\\Contracts\\Stock\\ReleaseStock', 'App\\Modules\\Inventory\\Contracts\\Stock\\PackStock'])
    ->toBeInterfaces();

arch('the stock contracts show nothing from inside Inventory')
    ->expect('App\\Modules\\Inventory\\Contracts\\Stock')
    ->not->toUse(['App\\Modules\\Inventory\\Domain', 'App\\Modules\\Inventory\\Application', 'App\\Modules\\Inventory\\Http', 'App\\Modules\\Inventory\\Infrastructure']);

arch('module code uses strict types')
    ->expect('App\\Modules')
    ->toUseStrictTypes();
