<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

final class MakeModuleCommand extends Command
{
    protected $signature = 'make:module {name : Module name in StudlyCase, e.g. Orders}';

    protected $description = 'Scaffold a module: layers, service provider and its own Postgres schema';

    private const LAYERS = ['Contracts', 'Domain', 'Application', 'Infrastructure', 'Http', 'Database/Migrations'];

    public function handle(Filesystem $files): int
    {
        $name = Str::studly((string) $this->argument('name'));
        $schema = Str::snake($name);
        $base = app_path("Modules/{$name}");

        if ($files->exists($base)) {
            $this->error("Module {$name} already exists.");

            return self::FAILURE;
        }

        foreach (self::LAYERS as $layer) {
            $files->ensureDirectoryExists("{$base}/{$layer}");
            $files->put("{$base}/{$layer}/.gitkeep", '');
        }

        $vars = ['{{name}}' => $name, '{{schema}}' => $schema];

        $files->put("{$base}/{$name}ServiceProvider.php", strtr(<<<'STUB'
<?php

declare(strict_types=1);

namespace App\Modules\{{name}};

use App\Support\Modules\ModuleServiceProvider;

final class {{name}}ServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return '{{name}}';
    }
}

STUB, $vars));

        $migration = date('Y_m_d_His')."_create_{$schema}_schema.php";
        $files->put("{$base}/Database/Migrations/{$migration}", strtr(<<<'STUB'
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS {{schema}}');
    }

    public function down(): void
    {
        DB::statement('DROP SCHEMA IF EXISTS {{schema}} CASCADE');
    }
};

STUB, $vars));

        $this->info("Module {$name} created in app/Modules/{$name} (schema: {$schema}).");
        $this->line("Next: add '{$name}' => ['".Str::kebab($name)."'] to config/api.php (modules) before adding routes in Http/routes/{app}_v1.php. See docs/api-conventions.md.");

        return self::SUCCESS;
    }
}
