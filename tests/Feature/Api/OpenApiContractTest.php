<?php

declare(strict_types=1);

use App\Http\Api\ApiGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-46: openapi/*.json is the API contract that the typed clients (@kiranamart/api-*) are built from.
 * It must match the code; if this fails, run `php artisan api:openapi` and commit the files.
 */

// Scramble reads column types of models from the database, so the schema must be migrated.
uses(RefreshDatabase::class);

it('has committed OpenAPI files that match the code', function (): void {
    $this->artisan('api:openapi', ['--check' => true])->assertSuccessful();
});

it('describes each group with a relative server and fixed title', function (ApiGroup $group): void {
    /** @var array{info: array{title: string, version: string}, servers: list<array{url: string}>, paths: array<string, mixed>} $document */
    $document = json_decode((string) file_get_contents(base_path("openapi/{$group->docsName()}.json")), true, flags: JSON_THROW_ON_ERROR);

    expect($document['servers'])->toBe([['url' => '/'.$group->prefix()]])
        ->and($document['info']['version'])->toBe('v1')
        ->and($document['info']['title'])->toStartWith('KiranaMart ')
        ->and($document['paths'])->toHaveKey('/health');
})->with(ApiGroup::cases());
