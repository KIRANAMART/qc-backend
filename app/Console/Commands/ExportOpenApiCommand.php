<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Api\ApiGroup;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Writes the OpenAPI document of every API group to openapi/{app}-v1.json (KAN-46).
 * These committed files are the contract: reviewers see API changes in the PR diff, and
 * the typed npm clients (@kiranamart/api-*) are generated from them.
 *
 *   php artisan api:openapi           regenerate the files
 *   php artisan api:openapi --check   fail if a committed file is out of date (used by a test)
 */
final class ExportOpenApiCommand extends Command
{
    protected $signature = 'api:openapi {--check : Only compare, do not write}';

    protected $description = 'Export the OpenAPI document of each API group to openapi/*.json';

    public function handle(Filesystem $files): int
    {
        $outdated = [];
        $files->ensureDirectoryExists(base_path('openapi'));

        foreach (ApiGroup::cases() as $group) {
            $target = base_path("openapi/{$group->docsName()}.json");
            $temp = tempnam(sys_get_temp_dir(), 'openapi-');

            $this->callSilently('scramble:export', ['--api' => $group->docsName(), '--path' => $temp]);
            $fresh = $files->get($temp)."\n";
            $files->delete($temp);

            if ($files->exists($target) && $files->get($target) === $fresh) {
                $this->line("  up to date  openapi/{$group->docsName()}.json");

                continue;
            }

            $outdated[] = "openapi/{$group->docsName()}.json";

            if (! $this->option('check')) {
                $files->put($target, $fresh);
                $this->info("  written     openapi/{$group->docsName()}.json");
            }
        }

        if ($this->option('check') && $outdated !== []) {
            $this->error('Out of date: '.implode(', ', $outdated).'. Run: php artisan api:openapi');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
