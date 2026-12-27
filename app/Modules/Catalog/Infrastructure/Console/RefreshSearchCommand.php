<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Console;

use App\Modules\Catalog\Application\Search\DeleteOldSearchCounts;
use App\Modules\Catalog\Application\Search\LoadSynonyms;
use App\Modules\Catalog\Application\Search\RebuildSearchIndex;
use Illuminate\Console\Command;

/** php artisan catalog:refresh-search, every night (routes/console.php) and by hand after a change of the word list. */
final class RefreshSearchCommand extends Command
{
    protected $signature = 'catalog:refresh-search';

    protected $description = 'Load the word list of the product search, index all products again and delete old search counts';

    public function handle(LoadSynonyms $synonyms, RebuildSearchIndex $rebuild, DeleteOldSearchCounts $deleteOld): int
    {
        $this->info("Loaded {$synonyms()} meaning(s), looked at {$rebuild()} product(s), deleted {$deleteOld()} old count(s).");

        return self::SUCCESS;
    }
}
