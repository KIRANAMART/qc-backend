<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Jobs;

use App\Modules\Catalog\Application\Media\ImageFiles;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Removes picture files nobody points to any more. */
final class DeleteImageFiles implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @param  list<string>  $keys */
    public function __construct(public readonly array $keys)
    {
        $this->onQueue('media');
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 300, 1800, 7200];
    }

    public function handle(ImageFiles $files): void
    {
        $files->delete(...$this->keys);
    }
}
