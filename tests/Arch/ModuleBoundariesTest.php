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

arch('module code uses strict types')
    ->expect('App\\Modules')
    ->toUseStrictTypes();
