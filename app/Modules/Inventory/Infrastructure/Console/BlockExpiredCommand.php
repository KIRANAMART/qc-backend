<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Console;

use App\Modules\Inventory\Application\Batches\BlockAllOverdue;
use Illuminate\Console\Command;

/** php artisan inventory:block-expired, every night (routes/console.php). Safe to run again at any time. */
final class BlockExpiredCommand extends Command
{
    protected $signature = 'inventory:block-expired';

    protected $description = 'Take batches past their last day to sell off sale';

    public function handle(BlockAllOverdue $block): int
    {
        $this->info("{$block()} product(s) of stores checked.");

        return self::SUCCESS;
    }
}
