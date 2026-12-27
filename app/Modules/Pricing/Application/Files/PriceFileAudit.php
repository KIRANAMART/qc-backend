<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Pricing\Domain\Models\PriceFile;

/** Who changed prices with which file. The prices themselves are in the price history, with the id of the file. */
final class PriceFileAudit
{
    public function __construct(private readonly RecordAudit $audit) {}

    /** @param  'started'|'stopped'|'finished'  $what */
    public function record(string $what, PriceFile $file): void
    {
        $this->audit->record('pricing', "price_file.{$what}", 'price_file', $file->id, after: ['number' => $file->displayNumber(), 'file_name' => $file->file_name, ...($file->counts ?? [])]);
    }
}
