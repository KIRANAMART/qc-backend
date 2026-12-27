<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;

/** POST /admin/v1/pricing/price-files: a link to send the file straight to storage. */
final class StartPriceUpload
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly PriceFileStorage $storage,
    ) {}

    /** @return array{file: PriceFile, upload: FileLink} */
    public function __invoke(string $fileName): array
    {
        $file = PriceFile::query()->create([
            'status' => PriceFileStatus::Uploading, 'file_name' => $fileName, 'created_by_id' => $this->staff->id(), 'created_by_name' => $this->staff->name(),
        ])->refresh();

        return ['file' => $file, 'upload' => $this->storage->uploadLink($file)];
    }
}
