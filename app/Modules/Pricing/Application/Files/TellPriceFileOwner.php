<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Identity\Contracts\NotifiesStaff;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Modules\Pricing\Infrastructure\Notifications\PriceFileEnded;

/** Email to who started the file, because a big one takes minutes. A mail that fails never fails the file. */
final class TellPriceFileOwner
{
    public function __construct(private readonly NotifiesStaff $staff) {}

    public function about(PriceFile $file): void
    {
        rescue(fn () => $this->staff->send($file->created_by_id, new PriceFileEnded($file->displayNumber(), $file->file_name, $file->counts ?? [], $file->problem)));
    }
}
