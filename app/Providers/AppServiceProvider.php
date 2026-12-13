<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Api\ApiGroup;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Server;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // One OpenAPI document per app group. Docs UI is visible only in the local environment.
        foreach (ApiGroup::cases() as $group) {
            Scramble::registerApi($group->docsName(), ['api_path' => $group->prefix()])
                ->withDocumentTransformers(function (OpenApi $openApi) use ($group): void {
                    // Same document on every machine (no APP_URL or APP_NAME inside), so the committed
                    // openapi/*.json and the generated API clients (KAN-46) only change when the API changes.
                    $openApi->info->title = 'KiranaMart '.ucfirst($group->value).' API';
                    $openApi->info->version = 'v1';
                    $openApi->servers = [Server::make('/'.$group->prefix())];
                })
                ->expose(ui: "/docs/{$group->docsName()}", document: "/docs/{$group->docsName()}.json");
        }
    }
}
