<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Console;

use App\Modules\Catalog\Application\Categories\SeedStarterCategories;
use Illuminate\Console\Command;

/** php artisan catalog:seed-categories, by hand on a new environment (KAN-380). Safe to run again. */
final class SeedCategoriesCommand extends Command
{
    protected $signature = 'catalog:seed-categories';

    protected $description = 'Add the starter category tree. Categories that are already there are not changed';

    public function handle(SeedStarterCategories $seed): int
    {
        $result = $seed(require __DIR__.'/../../Database/Starter/categories.php');

        foreach ($result->leftOut as $name => $reason) {
            $this->warn("Left out {$name} and everything below it: {$reason}");
        }
        $this->info("Added {$result->added} categories, {$result->kept} were already there.");

        return self::SUCCESS;
    }
}
