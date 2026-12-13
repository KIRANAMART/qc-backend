<?php

declare(strict_types=1);

use App\Http\Api\ApiGroup;

/*
 * KAN-46: every API group has exactly one typed client package in clients/api-{app}.
 */

it('has one client package per API group', function (): void {
    $root = dirname(__DIR__, 3);
    $expected = array_map(fn (ApiGroup $group): string => "api-{$group->value}", ApiGroup::cases());
    $actual = array_map('basename', glob("{$root}/clients/api-*", GLOB_ONLYDIR) ?: []);
    sort($expected);
    sort($actual);

    expect($actual)->toBe($expected);

    foreach (ApiGroup::cases() as $group) {
        /** @var array{name: string} $manifest */
        $manifest = json_decode((string) file_get_contents("{$root}/clients/api-{$group->value}/package.json"), true, flags: JSON_THROW_ON_ERROR);

        expect($manifest['name'])->toBe("@kiranamart/api-{$group->value}");
    }
});
